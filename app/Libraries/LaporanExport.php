<?php

namespace App\Libraries;

use CodeIgniter\HTTP\ResponseInterface;

class LaporanExport
{
    // Logo (relatif terhadap folder public)
    private const LOGO_FILE = 'assets/logo_sdi.png';

    public static function logoPath(): ?string
    {
        $path = FCPATH . self::LOGO_FILE;

        return is_file($path) ? $path : null;
    }

    /**
     * @param string $format excel | word | pdf
     */
    public static function respond(
        ResponseInterface $response,
        string $format,
        array $rows,
        string $nameKey,
        string $periode,
        string $kelasLabel,
        string $fileSuffix,
    ): ResponseInterface {
        $title = 'Laporan Presensi Siswa';

        switch ($format) {
            case 'word':
                $body = PresensiDocx::build($rows, $nameKey, $title, $periode, $kelasLabel, self::logoPath());
                $mime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
                $ext  = 'docx';
                break;

            case 'pdf':
                $body = PresensiPdf::build($rows, $nameKey, $title, $periode, $kelasLabel, self::logoPath());
                $mime = 'application/pdf';
                $ext  = 'pdf';
                break;

            default:
                $body = PresensiXlsx::build($rows, $nameKey, $title, $periode, $kelasLabel);
                $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
                $ext  = 'xlsx';
        }

        return $response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'attachment; filename="laporan_presensi_' . $fileSuffix . '.' . $ext . '"')
            ->setBody($body);
    }
}
