<?php

declare(strict_types=1);

return [
    // ----------[ Actions ]----------

    'actions.delete' => 'Delete book',
    'actions.delete_line' => '{1} :count page · Gone for good|[0,*] :count pages · Gone for good',
    'actions.delete_question' => 'Delete :title?',
    'actions.deleted' => 'Book deleted',

    // ----------[ Addressed Record ]----------

    'addressed_record.open_label' => 'Open book',
    'addressed_record.open_page_label' => 'Open page',

    // ----------[ Card ]----------

    'card.label' => 'Book',
    'card.line' => 'Book · :pages',
    'card.pages' => '{1} :written of :count page|[2,*] :written of :count pages',

    // ----------[ Contents ]----------

    'contents.delete_chapter_line' => '{0} Can be restored|{1} With :count page · Can be restored|[2,*] With :count pages · Can be restored',
    'contents.delete_page_line' => 'Can be restored',
    'contents.delete_question' => 'Delete :title?',

    // ----------[ Deleted ]----------

    'deleted.chapter' => 'Chapter',

    // ----------[ Domain ]----------

    'domain.description' => 'Write designs, manuals and research together with your agents, page by page, in chapters.',
    'domain.title' => 'Books',

    // ----------[ Navigation ]----------

    'navigation.words' => 'guide, manual',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',

    // ----------[ Frontend ]----------

    'frontend.ask.ask' => 'Ask',
    'frontend.ask.writer' => 'Ask :name',
    'frontend.contents.add_chapter' => 'Add chapter',
    'frontend.contents.add_page' => 'Add page',
    'frontend.contents.all_deleted' => 'Deleted · :count',
    'frontend.contents.delete' => 'Delete',
    'frontend.contents.drag' => 'Move :title',
    'frontend.contents.move_down' => 'Move down',
    'frontend.contents.move_up' => 'Move up',
    'frontend.contents.new_chapter' => 'New chapter',
    'frontend.contents.new_page' => 'New page',
    'frontend.contents.rename' => 'Rename',
    'frontend.cover.all_pages' => '{1} :count page|[0,*] :count pages',
    'frontend.cover.chapters' => 'Chapters',
    'frontend.cover.continue' => 'Continue',
    'frontend.cover.new' => ':count new',
    'frontend.cover.pages' => '{1} :written of :count page|[2,*] :written of :count pages',
    'frontend.cover.read' => 'Start reading',
    'frontend.index.column.book' => 'Book',
    'frontend.index.column.changed' => 'Updated',
    'frontend.index.column.pages' => 'Pages',
    'frontend.index.column.project' => 'Project',
    'frontend.index.column.writer' => 'Working on it',
    'frontend.index.none' => 'No books yet',
    'frontend.index.written' => ':written of :count',
    'frontend.new.about' => 'What it is about',
    'frontend.new.about_placeholder' => 'A few lines are enough',
    'frontend.new.add_chapter' => 'Add chapter',
    'frontend.new.chapter' => 'Chapter :number',
    'frontend.new.chapters' => 'Chapters',
    'frontend.new.create' => 'Create book',
    'frontend.new.no_project' => 'None',
    'frontend.new.project' => 'Project',
    'frontend.new.remove_chapter' => 'Remove :title',
    'frontend.new.start_from' => 'Start from',
    'frontend.new.title' => 'New book',
    'frontend.new.title_field' => 'Title',
    'frontend.new.untitled' => 'Untitled',
    'frontend.new.writer' => 'Written by',
    'frontend.page.close_to_it' => 'Similar pages',
    'frontend.page.copy_link' => 'Copy link',
    'frontend.page.deleted' => 'Deleted',
    'frontend.page.done' => 'Done',
    'frontend.page.edit' => 'Edit page',
    'frontend.page.gone' => 'This page was deleted',
    'frontend.page.key_add_block' => 'Add a block while editing',
    'frontend.page.key_move_down' => 'Move down in the contents',
    'frontend.page.key_move_up' => 'Move up in the contents',
    'frontend.page.menu' => 'Page',
    'frontend.page.next' => 'Next page',
    'frontend.page.next_new' => 'Next new page',
    'frontend.page.next_part' => 'Next new part',
    'frontend.page.previous_part' => 'Previous new part',
    'frontend.page.put_back' => 'Restore',
    'frontend.page.search' => 'Search',
    'frontend.page.write_yourself' => 'Write it yourself',
    'frontend.status.planned' => 'Planned',
    'frontend.status.writing' => 'Writing',

    // ----------[ Mark ]----------

    'mark.created' => 'Book created',
    'mark.created_group' => ':count books created',

    // ----------[ Mcp ]----------

    'mcp.tools.book_chapters_create.book.description' => 'The id of the book.',
    'mcp.tools.book_chapters_create.description' => 'Adds a chapter to a book.',
    'mcp.tools.book_chapters_create.previous.description' => 'The id of the chapter it comes after; at the end when left out.',
    'mcp.tools.book_chapters_create.title.description' => 'The title of the chapter.',
    'mcp.tools.book_chapters_delete.book.description' => 'The id of the book.',
    'mcp.tools.book_chapters_delete.chapter.description' => 'The id of the chapter.',
    'mcp.tools.book_chapters_delete.description' => 'Deletes a chapter with all pages in it. Move the pages to keep first; your user can put it back.',
    'mcp.tools.book_chapters_move.book.description' => 'The id of the book.',
    'mcp.tools.book_chapters_move.chapter.description' => 'The id of the chapter.',
    'mcp.tools.book_chapters_move.description' => 'Moves a chapter with its pages.',
    'mcp.tools.book_chapters_move.done' => 'Moved a chapter',
    'mcp.tools.book_chapters_move.previous.description' => 'The id of the chapter it comes after; first in the book when left out.',
    'mcp.tools.book_chapters_update.book.description' => 'The id of the book.',
    'mcp.tools.book_chapters_update.chapter.description' => 'The id of the chapter.',
    'mcp.tools.book_chapters_update.description' => 'Gives a chapter another title.',
    'mcp.tools.book_chapters_update.title.description' => 'The new title.',
    'mcp.tools.book_pages_create.body.description' => 'The text in Markdown. It opens with one or two sentences that say what the page is about, and its headings start with ##.',
    'mcp.tools.book_pages_create.book.description' => 'The id of the book.',
    'mcp.tools.book_pages_create.chapter.description' => 'The id of the chapter.',
    'mcp.tools.book_pages_create.description' => 'Adds one page to a chapter. A page without a text is planned: the reader sees that it comes.',
    'mcp.tools.book_pages_create.previous.description' => 'The id of the page it comes after; at the end of the chapter when left out.',
    'mcp.tools.book_pages_create.status.description' => 'Written when left out with a text. Say writing while you go on with it, or planned for only its first sentence and headings.',
    'mcp.tools.book_pages_create.title.description' => 'The title of the page. The text does not repeat it.',
    'mcp.tools.book_pages_delete.description' => 'Deletes one page. Your user can put it back.',
    'mcp.tools.book_pages_delete.page.description' => 'The id of the page.',
    'mcp.tools.book_pages_move.book.description' => 'The id of the book.',
    'mcp.tools.book_pages_move.chapter.description' => 'The id of the chapter it goes to; it stays in its own when left out.',
    'mcp.tools.book_pages_move.description' => 'Moves one page within its book.',
    'mcp.tools.book_pages_move.done' => 'Moved a page',
    'mcp.tools.book_pages_move.page.description' => 'The id of the page.',
    'mcp.tools.book_pages_move.previous.description' => 'The id of the page it comes after; first in the chapter when left out.',
    'mcp.tools.book_pages_read.description' => 'Reads one page of a book, or the list of its revisions.',
    'mcp.tools.book_pages_read.page.description' => 'The id of the page.',
    'mcp.tools.book_pages_read.revision.description' => 'The number of an earlier revision to read; the newest when left out.',
    'mcp.tools.book_pages_read.scope.description' => 'What to read: whole for the text, or revisions for the list of its revisions. The text when left out.',
    'mcp.tools.book_pages_update.body.description' => 'The whole new text of this page, in Markdown.',
    'mcp.tools.book_pages_update.description' => 'Changes one page; what is left out stays, and no other page changes. A new text is a new revision.',
    'mcp.tools.book_pages_update.page.description' => 'The id of the page.',
    'mcp.tools.book_pages_update.status.description' => 'How far the page is; written when left out with a text.',
    'mcp.tools.book_pages_update.title.description' => 'The title of the page.',
    'mcp.tools.books_create.chapters.description' => 'The titles of its chapters, in their order.',
    'mcp.tools.books_create.description' => 'Makes a book with its chapters and answers with their ids. Then add its pages one by one with book_pages_create.',
    'mcp.tools.books_create.project.description' => 'The id of the project it is about; the one you work in when left out.',
    'mcp.tools.books_create.summary.description' => 'What it is about, in one sentence.',
    'mcp.tools.books_create.title.description' => 'The title, in a few words.',
    'mcp.tools.books_create.type.description' => 'What it is for, which gives the chapters when you name none. An empty one starts with one page.',
    'mcp.tools.books_delete.book.description' => 'The id of the book.',
    'mcp.tools.books_delete.description' => 'Deletes a book with all its pages, for good.',
    'mcp.tools.books_index.description' => 'Lists the books, newest first, each with its id, number, title, line, type and how many of its pages are written.',
    'mcp.tools.books_read.book.description' => 'The id of the book.',
    'mcp.tools.books_read.description' => 'Reads the contents of a book: its chapters and pages with their ids, how far each page is and its first sentence. Never the texts: book_pages_read gives one.',
    'mcp.tools.books_update.book.description' => 'The id of the book.',
    'mcp.tools.books_update.description' => 'Changes the title, the line or the type of a book; what is left out stays.',
    'mcp.tools.books_update.summary.description' => 'What it is about, in one sentence.',
    'mcp.tools.books_update.title.description' => 'The title, in a few words.',
    'mcp.tools.books_update.type.description' => 'What it is for. Its chapters stay as they are.',

    // ----------[ News ]----------

    'news.new' => 'New',
    'news.parts' => '{0} Updated|{1} :count new part|[2,*] :count new parts',

    // ----------[ Page ]----------

    'page.edit' => 'Edit page',
    'page.search' => 'Search this book',

    // ----------[ Page Resource ]----------

    'page_resource.action_notice' => 'Page saved',

    // ----------[ Refused ]----------

    'refused.page_elsewhere' => '":title" is a page of another book.',
    'refused.part_gone' => 'That is no longer in this book.',
    'refused.previous_elsewhere' => '":title" is in another chapter. Name a page of the chapter the page goes to.',
    'refused.project_gone' => 'That project does not exist.',
    'refused.revision_missing' => '":title" has no version :revision. Read its versions first.',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Book saved',
    'resource.created_notice' => 'Book created',

    // ----------[ Search ]----------

    'search.book' => 'Book',
    'search.page' => 'Book page',

    // ----------[ Type ]----------

    'type.empty.label' => 'Empty',
    'type.empty.line' => 'One blank page',
    'type.functional_design.chapters.costs' => 'Costs',
    'type.functional_design.chapters.questions' => 'Open questions',
    'type.functional_design.chapters.rules' => 'Rules',
    'type.functional_design.chapters.stored' => 'What is stored',
    'type.functional_design.chapters.what' => 'What it does',
    'type.functional_design.chapters.who' => 'Who it is for',
    'type.functional_design.label' => 'Functional design',
    'type.functional_design.line' => 'What it does, for whom and why',
    'type.manual.chapters.daily' => 'Every day',
    'type.manual.chapters.start' => 'Start here',
    'type.manual.chapters.trouble' => 'When something goes wrong',
    'type.manual.chapters.who' => 'Who to ask',
    'type.manual.label' => 'Manual',
    'type.manual.line' => 'How to do something',
    'type.research.chapters.found' => 'What we found',
    'type.research.chapters.looked' => 'What we looked at',
    'type.research.chapters.now' => 'What we do now',
    'type.research.chapters.question' => 'The question',
    'type.research.chapters.sources' => 'Sources',
    'type.research.label' => 'Research',
    'type.research.line' => 'What we found, and what it means',

    // ----------[ Writer ]----------

    'writer.gone' => 'Deleted',
];
