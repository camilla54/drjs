<?php

namespace App\Services;

use FPDF;

class ActivityReportPdf
{
    public function render(array $data): string
    {
        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->SetAutoPageBreak(false);
        $pdf->SetTitle('Rapport d’activité DRJS', true);
        $pdf->AddPage();
        $pdf->SetFillColor(15, 23, 42);
        $pdf->Rect(0, 0, 210, 43, 'F');
        $pdf->Image(public_path('drjs-haute-matsiatra.png'), 154, 6.5, 42);
        $pdf->SetTextColor(209, 250, 229);
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->Text(14, 12, $this->encode(config('app.name')));
        $pdf->SetTextColor(255);
        $pdf->SetFont('Helvetica', 'B', 22);
        $pdf->Text(14, 25, $this->encode('Rapport d’activité'));
        $pdf->SetFont('Helvetica', '', 11);
        $pdf->Text(14, 35, $this->encode($data['period']));

        foreach ($data['sections'] as $index => $section) {
            $x = 14 + ($index % 2) * 94;
            $y = 51 + intdiv($index, 2) * 62;
            $pdf->SetDrawColor(207, 219, 226);
            $pdf->Rect($x, $y, 88, 57);
            $pdf->SetTextColor(15, 23, 42);
            $pdf->SetFont('Helvetica', 'B', 11);
            $pdf->Text($x + 4, $y + 8, $this->encode($section['title']));
            $pdf->SetXY($x + 61, $y + 3);
            $pdf->Cell(24, 7, (string) $section['total'], 0, 0, 'R');
            $pdf->SetFont('Helvetica', '', 8.5);
            $pdf->SetTextColor(70, 90, 108);
            $pdf->Text($x + 4, $y + 14, $this->encode($section['basis']));
            $pdf->SetFont('Helvetica', '', 9);
            $rowY = $y + 22;
            $scale = max(1, $section['total'], ...array_values($section['rows']));
            foreach ($section['rows'] as $label => $count) {
                $pdf->Text($x + 4, $rowY, $this->encode($label));
                $pdf->SetFillColor(228, 236, 241);
                $pdf->Rect($x + 49, $rowY - 2.5, 21, 2.5, 'F');
                if ($count > 0) {
                    $pdf->SetFillColor(5, 150, 105);
                    $pdf->Rect($x + 49, $rowY - 2.5, 21 * $count / $scale, 2.5, 'F');
                }
                $pdf->SetXY($x + 70, $rowY - 4);
                $pdf->Cell(15, 6, (string) $count, 0, 0, 'R');
                $rowY += 7.5;
            }
        }

        $pdf->SetTextColor(15, 23, 42);
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->Text(14, 244, 'Mode de calcul');
        $pdf->SetTextColor(70, 90, 108);
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->SetY(248);
        foreach ($data['notes'] as $note) {
            $pdf->SetX(13);
            $pdf->MultiCell(184, 4.5, $this->encode($note), 0, 'L');
            $pdf->Ln(1);
        }
        $pdf->Line(14, 278, 196, 278);
        $pdf->Text(14, 285, $this->encode('Édité le '.$data['generated'].' · Heure de Madagascar'));
        $pdf->Text(187, 285, '1 / 1');

        return $pdf->Output('S');
    }

    private function encode(string $text): string
    {
        return mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
    }
}
