use serde::{Deserialize, Serialize};
use std::collections::BTreeMap;
use std::fs::{self, File};
use std::io::{self, Read, Write};
use std::path::PathBuf;

const GIB: u64 = 1024 * 1024 * 1024;
const MAX_FILE: u64 = 1024 * 1024;
const RELEASE_PART: u64 = 4;

#[derive(Clone, Default, Deserialize, Serialize)]
struct Window {
    period: u64,
    count: u64,
    bytes: u64,
}

impl Window {
    fn advance(&mut self, period: u64) {
        if self.period != period {
            *self = Self { period, ..Self::default() };
        }
    }

    fn charge(&mut self, bytes: u64) {
        self.count += 1;
        self.bytes += bytes;
    }
}

#[derive(Clone, Default, Deserialize, Serialize)]
#[serde(default)]
struct Totals {
    hour: Window,
    provider: Window,
    releases: BTreeMap<String, Release>,
    resets: BTreeMap<String, u64>,
}

#[derive(Clone, Default, Deserialize, Serialize)]
#[serde(default)]
struct Release {
    minute: Window,
    hour: Window,
    provider: Window,
}

pub struct Usage {
    folder: PathBuf,
    period_start: u64,
    period_seconds: u64,
    provider_requests: u64,
    provider_bytes: u64,
}

pub struct Reservation {
    release: String,
    hour: u64,
    provider: Option<u64>,
    bytes: u64,
}

impl Reservation {
    /// The release the room is reserved for.
    pub fn release(&self) -> &str {
        &self.release
    }
}

pub enum Admission {
    Reserved(Reservation),
    Limited(u64),
}

impl Usage {
    pub fn new(folder: PathBuf, start: u64, seconds: u64, requests: u64, bytes: u64) -> io::Result<Self> {
        if seconds == 0 || requests == 0 || bytes == 0 {
            return Err(io::ErrorKind::InvalidInput.into());
        }
        Ok(Self {
            folder,
            period_start: start,
            period_seconds: seconds,
            provider_requests: requests,
            provider_bytes: bytes,
        })
    }

    pub fn reserve(&self, now: u64, release: &str, door: &str, bytes: u64) -> io::Result<Admission> {
        let mut totals = self.read()?;
        let hour = now / 3600;
        let minute = now / 60;
        let provider = now.checked_sub(self.period_start).ok_or(io::ErrorKind::InvalidData)? / self.period_seconds;
        if totals.hour.period > hour || totals.provider.period > provider {
            return Err(io::ErrorKind::InvalidData.into());
        }
        totals.hour.advance(hour);
        totals.provider.advance(provider);
        totals.releases.retain(|_, release| release.hour.period == hour || release.provider.period == provider);
        totals.resets.retain(|_, until| *until > now);
        if totals.releases.len() >= 512 && !totals.releases.contains_key(release) && !forget_idle(&mut totals, hour) {
            return Ok(Admission::Limited(3600 - now % 3600));
        }
        let record = totals.releases.entry(release.to_owned()).or_default();
        record.minute.advance(minute);
        record.hour.advance(hour);
        record.provider.advance(provider);
        // Only a tunnel has a plan with a budget for each period.
        let provider = (door == "tunnel").then_some(provider);

        let mut retry = 0;
        if record.minute.count >= 600 {
            retry = 60 - now % 60;
        }
        if record.hour.bytes.saturating_add(bytes) > 2 * GIB || totals.hour.bytes.saturating_add(bytes) > 4 * GIB {
            retry = retry.max(3600 - now % 3600);
        }
        if provider.is_some()
            && (totals.provider.count >= self.provider_requests
                || totals.provider.bytes.saturating_add(bytes) > self.provider_bytes
                || record.provider.count >= self.provider_requests / RELEASE_PART
                || record.provider.bytes.saturating_add(bytes) > self.provider_bytes / RELEASE_PART)
        {
            retry = retry.max(self.period_seconds - (now - self.period_start) % self.period_seconds);
        }
        if retry > 0 {
            if totals.resets.len() >= 512 && !totals.resets.contains_key(release) {
                totals.resets.pop_first();
            }
            if totals.resets.insert(release.to_owned(), now + retry) != Some(now + retry) {
                self.write(&totals)?;
                self.write_summary(&totals)?;
            }
            return Ok(Admission::Limited(retry));
        }

        record.minute.charge(0);
        record.hour.charge(bytes);
        totals.hour.charge(bytes);
        if provider.is_some() {
            record.provider.charge(bytes);
            totals.provider.charge(bytes);
        }
        let changed = totals.resets.remove(release).is_some();
        self.write(&totals)?;
        if changed {
            self.write_summary(&totals)?;
        }
        Ok(Admission::Reserved(Reservation { release: release.to_owned(), hour, provider, bytes }))
    }

    pub fn settle(&self, reservation: Reservation, used: u64) -> io::Result<()> {
        let unused = reservation.bytes.saturating_sub(used);
        if unused == 0 {
            return Ok(());
        }
        let mut totals = self.read()?;
        if totals.hour.period == reservation.hour {
            totals.hour.bytes = totals.hour.bytes.saturating_sub(unused);
            if let Some(record) = totals.releases.get_mut(&reservation.release) {
                record.hour.bytes = record.hour.bytes.saturating_sub(unused);
            }
        }
        if reservation.provider == Some(totals.provider.period) {
            totals.provider.bytes = totals.provider.bytes.saturating_sub(unused);
            if let Some(record) = totals.releases.get_mut(&reservation.release) {
                record.provider.bytes = record.provider.bytes.saturating_sub(unused);
            }
        }
        self.write(&totals)
    }

    fn read(&self) -> io::Result<Totals> {
        let mut bytes = Vec::new();
        File::open(self.folder.join("totals"))?.take(MAX_FILE + 1).read_to_end(&mut bytes)?;
        if bytes.len() as u64 > MAX_FILE {
            return Err(io::ErrorKind::InvalidData.into());
        }
        serde_json::from_slice(&bytes).map_err(io::Error::other)
    }

    fn write(&self, totals: &Totals) -> io::Result<()> {
        self.replace("totals", totals)
    }

    fn write_summary(&self, totals: &Totals) -> io::Result<()> {
        self.replace("summary", &totals.resets)
    }

    fn replace(&self, name: &str, value: &impl Serialize) -> io::Result<()> {
        let stage = self.folder.join(format!("{name}.new"));
        let mut file = File::create(&stage)?;
        let bytes = serde_json::to_vec(value)?;
        file.write_all(&bytes)?;
        file.sync_all()?;
        fs::rename(stage, self.folder.join(name))?;
        File::open(&self.folder)?.sync_all()
    }
}

/// Drops the release with the fewest bytes this period among those not used this hour, if there is one.
fn forget_idle(totals: &mut Totals, hour: u64) -> bool {
    let idle = totals
        .releases
        .iter()
        .filter(|(_, release)| release.hour.period != hour)
        .min_by_key(|(_, release)| release.provider.bytes)
        .map(|(name, _)| name.clone());
    idle.and_then(|name| totals.releases.remove(&name)).is_some()
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn a_restarted_viewer_keeps_the_bytes_written_and_returns_the_remainder() -> io::Result<()> {
        let directory = std::env::temp_dir().join(crate::ticket::random()?);
        fs::create_dir(&directory)?;
        let result = (|| {
            fs::write(directory.join("totals"), b"{}")?;
            let usage = Usage::new(directory.clone(), 0, 3600, 20_000, 4000)?;
            let Admission::Reserved(first) = usage.reserve(10, "release", "tunnel", 800)? else {
                return Err(io::Error::other("expected reservation"));
            };
            assert!(matches!(usage.reserve(11, "release", "tunnel", 201)?, Admission::Limited(3589)));
            usage.settle(first, 400)?;
            let restarted = Usage::new(directory.clone(), 0, 3600, 20_000, 4000)?;
            assert!(matches!(restarted.reserve(12, "release", "tunnel", 601)?, Admission::Limited(3588)));
            assert!(matches!(restarted.reserve(13, "release", "tunnel", 600)?, Admission::Reserved(_)));
            assert!(matches!(restarted.reserve(3600, "release", "tunnel", 1000)?, Admission::Reserved(_)));
            fs::remove_file(directory.join("totals"))?;
            assert!(restarted.reserve(3601, "release", "tunnel", 1).is_err());
            Ok(())
        })();
        fs::remove_dir_all(&directory)?;
        result
    }

    #[test]
    fn thirty_readers_can_open_seven_screens_within_the_same_budget() -> io::Result<()> {
        for (frame_bytes, provider_requests, provider_bytes) in
            [(5 * 1024 * 1024, 2_000, 8 * GIB), (512 * 1024, 20_000, 1_000_000_000)]
        {
            let directory = std::env::temp_dir().join(crate::ticket::random()?);
            fs::create_dir(&directory)?;
            let result = (|| {
                fs::write(directory.join("totals"), b"{}")?;
                let usage = Usage::new(directory.clone(), 0, 30 * 24 * 3600, provider_requests, provider_bytes)?;
                for _ in 0..210 {
                    for bytes in [512, frame_bytes] {
                        assert!(matches!(usage.reserve(1, "release", "tunnel", bytes)?, Admission::Reserved(_)));
                    }
                }
                let totals = usage.read()?;
                assert_eq!(totals.provider.count, 420);
                assert_eq!(totals.provider.bytes, (frame_bytes + 512) * 210);
                Ok::<_, io::Error>(())
            })();
            fs::remove_dir_all(&directory)?;
            result?;
        }
        Ok(())
    }
}
