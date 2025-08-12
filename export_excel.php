<?php
// Include database connection
include 'db.php';

// Load PhpSpreadsheet (Install with `composer require phpoffice/phpspreadsheet`)
require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

// Create a new spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set document properties
$spreadsheet->getProperties()->setCreator("Online Voting System")
    ->setTitle("Votes Data");

// Add headers with bold styling
$headers = ['Voter Name', 'Position', 'Candidate Name'];
$sheet->fromArray([$headers], NULL, 'A1');

// Apply styling for header row
$headerStyle = [
    'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F81BD']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
];

$sheet->getStyle('A1:D1')->applyFromArray($headerStyle);

// Fetch data from votes table with JOIN
$query = "SELECT 
            CONCAT(vt.given_name, ' ', vt.last_name) AS voter_name, 
            v.position, 
            CONCAT(c.given_name, ' ', c.last_name) AS candidate_name 
          FROM votes v
          JOIN voters vt ON v.voter_id = vt.id
          JOIN candidates c ON v.candidate_id = c.id";
          
$result = $conn->query($query);

$rowNum = 2; // Start from row 2 (since row 1 is for headers)
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $sheet->fromArray([$row], NULL, "A$rowNum");
        $rowNum++;
    }
}

// Auto-adjust column width
foreach (range('A', 'D') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Add unique candidate names to a separate hidden column
$candidateListCol = 'J'; // Column J (hidden)
$sheet->setCellValue("$candidateListCol" . "1", 'Candidate List');

$queryCandidates = "SELECT DISTINCT CONCAT(given_name, ' ', last_name) AS candidate_name FROM candidates";
$resultCandidates = $conn->query($queryCandidates);

if ($resultCandidates->num_rows > 0) {
    $i = 2; // Start from row 2 in column J
    while ($row = $resultCandidates->fetch_assoc()) {
        $sheet->setCellValue("$candidateListCol$i", $row['candidate_name']);
        $i++;
    }
}
$candidateLastRow = $i - 1;

// Hide the column containing the candidate list
$sheet->getColumnDimension($candidateListCol)->setVisible(false);

// Add dropdown list for selecting a candidate in F3
$dataValidation = $sheet->getCell('F3')->getDataValidation();
$dataValidation->setType(DataValidation::TYPE_LIST);
$dataValidation->setErrorStyle(DataValidation::STYLE_STOP);
$dataValidation->setAllowBlank(false);
$dataValidation->setShowInputMessage(true);
$dataValidation->setShowErrorMessage(true);
$dataValidation->setShowDropDown(true);
$dataValidation->setFormula1("=$candidateListCol" . "2:$candidateListCol" . $candidateLastRow);

// Styling for "Enter Candidate Name" section
$sectionStyle = [
    'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFA500']], // Orange background
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
];

// Styling for "Total Votes" result
$resultStyle = [
    'font' => ['bold' => true, 'size' => 12],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
];

// Set cell values
$sheet->mergeCells('F2:G2'); // Merge for title
$sheet->mergeCells('F3:G3');
$sheet->setCellValue('F2', 'Select Candidate');
$sheet->mergeCells('F4:G4'); // Merge for result
$sheet->setCellValue('G5', "=COUNTIF(C2:C$rowNum, F3)"); // Formula to count votes

// Apply styles
$sheet->getStyle('F2:G2')->applyFromArray($sectionStyle);
$sheet->getStyle('F3')->applyFromArray($resultStyle);
$sheet->getStyle('F4:G4')->applyFromArray($sectionStyle);
$sheet->getStyle('G5')->applyFromArray($resultStyle);

// Auto-adjust column width for the section
$sheet->getColumnDimension('F')->setWidth(25);
$sheet->getColumnDimension('G')->setWidth(15);
$sheet->getRowDimension(2)->setRowHeight(25);
$sheet->getRowDimension(4)->setRowHeight(25);
$sheet->getRowDimension(5)->setRowHeight(25);

// Set file name
$filename = "votes_data_" . date('Y-m-d') . ".xlsx";

// Set headers for file download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// Save the file and output to browser
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
?>
