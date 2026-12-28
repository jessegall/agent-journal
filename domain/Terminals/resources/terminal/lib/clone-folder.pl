# Clones a folder of a Mac in one go, which writes no file anew; ends with 1 when the disk cannot:
#   perl clone-folder.pl <folder> <folder that is not there yet>
use strict;
use warnings;

# clonefileat, by its number in macOS, with both paths taken from the folder of now.
my ($CLONE, $FROM_HERE) = (462, -2);
my ($folder, $clone) = @ARGV;

exit(syscall($CLONE, $FROM_HERE, $folder, $FROM_HERE, $clone, 0) == 0 ? 0 : 1);
