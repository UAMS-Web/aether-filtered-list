<?php

declare(strict_types=1);

/**
 * Builds the editors' spreadsheet template, `docs/templates/filtered-list-template.xlsx`.
 *
 * Run from the repository root after changing a column or a sample row, and commit the file:
 *
 *     php scripts/build-spreadsheet-template.php
 *
 * The first sheet, List, is the one the site's spreadsheet importer reads: one header row, then
 * one item per row. Every header is a spelling the block recognizes, or a yes/no column it
 * recognizes from its values, so a table imported from the file shows with no column roles
 * changed; `tests/Integration/SpreadsheetTemplateTest.php` checks that against the committed file.
 * Lists holds the choices behind the Level, Group and Format dropdowns, and Instructions repeats
 * the wiki page "The spreadsheet template" in short. Ported from the WordPress plugin's
 * `scripts/build-excel-template.py`.
 *
 * PhpSpreadsheet arrives with `maatwebsite/excel`, the library the site's importer reads the file
 * with. The file's dates are fixed, so a rebuild with no change in this script changes no cell.
 */

use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require __DIR__.'/../vendor/autoload.php';

// The sample rows' program names and credentials, and the header fill color
// cspell:ignore APRN MPAS Boozman DCDADB

$output = __DIR__.'/../docs/templates/filtered-list-template.xlsx';

// Each column: header, width, and the note an editor sees on the header cell
$columns = [
    ['Name', 34, 'Required. The item\'s name, for example Nursing, Aspirin or Jane Smith. A subtitle goes in the next column.'],
    ['Subtitle', 14, 'Optional. Shown in parentheses after the name, for example BSN, PharmD or 81 mg.'],
    ['Group', 38, 'Optional. Shown under the name, and offered as a dropdown filter: a college, a drug class or a clinic. Pick from the list or type your own.'],
    ['Subgroup', 30, 'Optional. Shown after the group, for example a department.'],
    ['Level', 20, 'Optional filter. Pick from the list or type your own. For more than one, separate them with commas, for example Graduate, Certificate.'],
    ['Format', 24, 'Optional filter. Pick from the list. For more than one, separate them with commas, for example Online, Hybrid.'],
    ['Location', 30, 'Optional. Campus or city, for example Little Rock. Separate several with commas. Shown, and searchable, but not a filter.'],
    ['Evening Classes', 16, 'Optional yes/no column: Yes or No. Each yes/no column becomes a choice in one shared filter group. Rename it, or add more, as long as every cell is Yes, No or blank.'],
    ['Part Time', 12, 'Optional yes/no column: Yes or No.'],
    ['Description', 70, 'Optional. Plain sentences, shown in the details window.'],
    ['Page URL', 44, 'Optional. The full address of the item\'s own page, starting with https://, or a path on this site starting with /.'],
    ['Search Keywords', 30, 'Optional. Extra words people might search for, separated by commas. Not shown.'],
];

// The sample rows, in the columns' order; their details are placeholders
$samples = [
    ['Medicine', 'MD', 'College of Medicine', '', 'Professional', 'On Campus', 'Little Rock', 'No', 'No', 'Sample row. Replace with the approved description.', 'https://medicine.uams.edu/', 'physician, medical school, doctor'],
    ['Nursing', 'BSN', 'College of Nursing', '', 'Undergraduate', 'On Campus', 'Little Rock', 'No', 'No', 'Sample row. Replace with the approved description.', 'https://nursing.uams.edu/', 'RN, registered nurse'],
    ['Nursing Practice', 'DNP', 'College of Nursing', '', 'Graduate', 'Online', '', 'Yes', 'Yes', 'Sample row. Replace with the approved description.', 'https://nursing.uams.edu/', 'nurse practitioner, APRN'],
    ['Pharmacy', 'PharmD', 'College of Pharmacy', '', 'Professional', 'On Campus', 'Little Rock', 'No', 'No', 'Sample row. Replace with the approved description.', 'https://pharmacy.uams.edu/', 'pharmacist'],
    ['Physician Assistant Studies', 'MPAS', 'College of Health Professions', 'Department of Physician Assistant Studies', 'Graduate', 'On Campus', 'Little Rock', 'No', 'No', 'Sample row. Replace with the approved description.', 'https://healthprofessions.uams.edu/', 'PA'],
    ['Public Health', 'MPH', 'Fay W. Boozman College of Public Health', '', 'Graduate', 'On Campus, Hybrid', 'Little Rock', 'Yes', 'Yes', 'Sample row. Replace with the approved description.', 'https://publichealth.uams.edu/', 'epidemiology, community health'],
];

// The dropdowns' choices
$lists = [
    'Levels' => ['Level', ['Undergraduate', 'Graduate', 'Professional', 'Certificate']],
    'Groups' => ['Group', ['College of Medicine', 'College of Nursing', 'College of Pharmacy', 'College of Health Professions', 'Fay W. Boozman College of Public Health', 'Graduate School']],
    'Formats' => ['Format', ['On Campus', 'Online', 'Hybrid']],
];

$instructions = [
    ['Filtered List template', ''],
    ['What this is', 'One row per item on the List sheet: a program, a medication, a provider. Import the file into a table entry, then show that entry with the Filtered List block. The sample rows are degree programs.'],
    ['Before you import', 'Delete or replace the six sample rows. Their descriptions are placeholders and their details are not verified.'],
    ['Which cells to edit', 'The List sheet, from row 2 down, and the header row if you rename, add or remove columns. The block reads each column by its header, so columns can be in any order.'],
    ['Required columns', 'Name. Every other column is optional: delete the ones you do not need, and a blank cell is simply not shown.'],
    ['Adding your own columns', 'Add any column you collect, such as Length or Strength. The block shows it, and offers it as a filter when its values are short and repeat. In the block, Column Roles sets what each column does.'],
    ['Yes/no columns', 'A column holding only Yes and No (or blank) becomes a choice in one shared filter group, such as Evening Classes and Part Time.'],
    ['Formatting', 'Keep text plain: the importer keeps the text of each cell and drops bold, italics and colors.'],
    ['Importing', 'Upload the file to the table spreadsheets asset container, select it in the table entry\'s importer field, and activate the import. The importer reads only the first sheet, List, so keep it first.'],
    ['Updating the list', 'Change the spreadsheet and import it again into the same table entry, or edit the table in the entry. The block reads the table each time the page is shown.'],
    ['Adding a group', 'Add it to column B of the Lists sheet. The Group dropdown on the List sheet picks it up. Levels and formats work the same way in columns A and C.'],
];

$spreadsheet = new Spreadsheet;
$spreadsheet->getProperties()
    ->setCreator('UAMS Web Services')
    ->setLastModifiedBy('UAMS Web Services')
    ->setTitle('Filtered List template')
    ->setCreated(1767225600)
    ->setModified(1767225600);
$spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(11);

// The List sheet: the header, its notes, then the samples
$list = $spreadsheet->getActiveSheet();
$list->setTitle('List');

foreach ($columns as $index => [$header, $width, $note]) {
    $address = chr(ord('A') + $index).'1';
    $list->setCellValue($address, $header);
    $list->getComment($address)->getText()->createText($note);
    $list->getColumnDimension(chr(ord('A') + $index))->setWidth($width);
}

$last = chr(ord('A') + count($columns) - 1);
$list->getStyle("A1:{$last}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DCDADB');
$list->fromArray($samples, null, 'A2', true);
$list->freezePane('B2');
$list->setAutoFilter("A1:{$last}".(count($samples) + 1));

// The Lists sheet and the named ranges the dropdowns read
$choices = $spreadsheet->createSheet();
$choices->setTitle('Lists');
$column = 'A';

foreach ($lists as $name => [$header, $values]) {
    $choices->setCellValue("{$column}1", $header);
    $choices->fromArray(array_map(static fn (string $value): array => [$value], $values), null, "{$column}2", true);
    $choices->getColumnDimension($column)->setWidth($name === 'Groups' ? 40 : 18);
    $spreadsheet->addNamedRange(new NamedRange($name, $choices, "\${$column}\$2:\${$column}\$30"));
    $column++;
}

$choices->getStyle('A1:C1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DCDADB');

// Dropdowns that suggest a choice and accept any other
foreach (['E' => ['Levels', 'Level'], 'C' => ['Groups', 'Group'], 'F' => ['Formats', 'Format']] as $letter => [$range, $title]) {
    $validation = new DataValidation;
    $validation->setType(DataValidation::TYPE_LIST)
        ->setErrorStyle(DataValidation::STYLE_INFORMATION)
        ->setAllowBlank(true)
        ->setShowDropDown(true)
        ->setShowErrorMessage(true)
        ->setErrorTitle($title)
        ->setError('Not in the list. Several choices separated by commas are fine; press OK to keep it.')
        ->setFormula1("={$range}");
    $list->setDataValidation("{$letter}2:{$letter}500", $validation);
}

// The Instructions sheet
$help = $spreadsheet->createSheet();
$help->setTitle('Instructions');
$help->fromArray($instructions, null, 'A1', true);
$help->getColumnDimension('A')->setWidth(24);
$help->getColumnDimension('B')->setWidth(100);
$help->getStyle('A1:A'.count($instructions))->getFont()->setBold(true);
$help->getStyle('A1')->getFont()->setSize(14);
$help->getStyle('B1:B'.count($instructions))->getAlignment()->setWrapText(true);

// Open on the List sheet, which the importer reads
$spreadsheet->setActiveSheetIndex(0);

if (! is_dir(dirname($output))) {
    mkdir(dirname($output), 0o755, true);
}

new Xlsx($spreadsheet)->save($output);
echo 'Wrote '.realpath($output).PHP_EOL;
