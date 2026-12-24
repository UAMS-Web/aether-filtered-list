<?php

declare(strict_types=1);

use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use UAMSWeb\Aether\FilteredList\Table\Column;
use UAMSWeb\Aether\FilteredList\Table\ItemParser;

/**
 * The editors' spreadsheet template, `docs/templates/filtered-list-template.xlsx`, imported the
 * way the site's importer imports it and shown by the block with no column roles chosen.
 *
 * `importedTemplate()` repeats what `HandleTableDataImporterTrigger` in `uams-web/aether-tables`
 * (at b9b716f76bf36d35713783c5a0e0c8513b717a7b) does with a spreadsheet: it reads the first sheet
 * through PhpSpreadsheet, the library `maatwebsite/excel` reads it with, turns every cell into a
 * string, pads each row to the header's width, and trims each cell.
 *
 * @command  vendor/bin/pest tests/Integration/SpreadsheetTemplateTest.php
 */

/**
 * The template's first sheet as the importer stores it in `table_data`.
 *
 * @return list<array{cells: list<string>}> The rows, header first.
 */
function importedTemplate(): array
{
    // cspell:ignore MPAS
    // Read the first sheet, as the importer does
    $sheet = IOFactory::load(__DIR__.'/../../docs/templates/filtered-list-template.xlsx')->getSheet(0);
    $rows = $sheet->toArray(null, true, true, false);
    $width = count($rows[0] ?? []);

    // Turn each cell into a trimmed string, and pad each row to the header's width
    $imported = [];
    foreach ($rows as $row) {
        $cells = array_map(static fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '', array_values($row));
        $imported[] = ['cells' => array_pad($cells, $width, '')];
    }

    return $imported;
}

it('keeps the List sheet first, where the importer reads, with the Lists and Instructions sheets after it', function (): void {
    // Read the sheet names
    $names = IOFactory::load(__DIR__.'/../../docs/templates/filtered-list-template.xlsx')->getSheetNames();

    // Expect List first
    expect($names)->toBe(['List', 'Lists', 'Instructions']);
});

it('gives every column of the imported template its role from its header or values, with none chosen', function (): void {
    // Parse the imported rows with no roles chosen
    $parsed = new ItemParser()->parse(importedTemplate(), []);
    $roles = array_map(static fn (Column $column): array => [$column->label, $column->role, $column->suggested], $parsed['columns']);

    // Expect each column's intended role, suggested rather than chosen, and nothing missing
    expect($roles)->toBe([
        ['Name', Column::NAME, Column::NAME],
        ['Subtitle', Column::SUBTITLE, Column::SUBTITLE],
        ['Group', Column::GROUP, Column::GROUP],
        ['Subgroup', Column::SUBGROUP, Column::SUBGROUP],
        ['Level', Column::FILTER, Column::FILTER],
        ['Format', Column::FILTER, Column::FILTER],
        ['Location', Column::FACT, Column::FACT],
        ['Evening Classes', Column::OPTION, Column::OPTION],
        ['Part Time', Column::OPTION, Column::OPTION],
        ['Description', Column::DESCRIPTION, Column::DESCRIPTION],
        ['Page URL', Column::URL, Column::URL],
        ['Search Keywords', Column::KEYWORDS, Column::KEYWORDS],
    ])
        ->and($parsed['missing'])->toBe([])
        ->and(count($parsed['items']))->toBe(6);
});

it('shows the imported template as cards with its filters, with no column roles chosen', function (): void {
    // Serve a table entry holding the imported template, and render the block on it with no roles chosen
    serveEntries(['template' => tableEntry('template', array_map(static fn (array $row): array => $row['cells'], importedTemplate()))]);
    $values = [
        'id' => 'tpl',
        'table' => ['template'],
        'column_roles' => [],
        'block_heading' => 'Degree Programs',
        'item_singular' => 'program',
        'item_plural' => 'programs',
        'background_color' => 'bg-white',
    ];

    /** @var view-string $view */
    $view = 'page_builder._uamsweb_block_filtered_list';
    $document = HTMLDocument::createFromString('<!DOCTYPE html><html lang="en"><body>'.View::make($view, [...$values, 'block' => $values])->render().'</body></html>', LIBXML_NOERROR);
    $text = static fn (string $selector): array => array_map(
        static fn (Element $element): string => trim((string) preg_replace('/\s+/', ' ', $element->textContent ?? '')),
        iterator_to_array($document->querySelectorAll($selector)),
    );

    // Expect a card per sample row, in natural order, and the group, level, format and yes/no filters
    expect($text('li.uamsweb-filtered-list__card [data-fl-name]'))->toBe([
        'Medicine (MD)',
        'Nursing (BSN)',
        'Nursing Practice (DNP)',
        'Pharmacy (PharmD)',
        'Physician Assistant Studies (MPAS)',
        'Public Health (MPH)',
    ])
        ->and($text('[data-fl-status]'))->toBe(['6 programs'])
        ->and($text('[data-fl-filters] legend, [data-fl-filters] label[for$="-group"]'))->toBe(['Group', 'Level', 'Format', 'Options'])
        ->and($document->querySelector('.uamsweb-filtered-list__notice'))->toBeNull();
});
