<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Helpers\Datatables\Datatables;
use App\Models\MCategory;
use App\Models\MProduct;
use App\Models\MUser;
use CodeIgniter\HTTP\ResponseInterface;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Fpdf\Fpdf;
use Exception;

class Category extends BaseController
{
    protected $categoryModel;
    protected $productModel;
    protected $bc;
    protected $db;
    public function __construct()
    {
        $this->categoryModel = new MCategory();
        $this->productModel = new MProduct();
        $this->bc = [
            [
                'Setting',
                'Category'
            ]
        ];
    }

    public function index()
    {
        return view('master/category/v_category', [
            'title' => 'Category',
            'akses' => null,
            'breadcrumb' => $this->bc,
            'section' => 'Setting Category',
        ]);
    }

    private function formatCategoryRows($table)
    {
        $table->updateRow(function ($db, $no) {
            $btn_products = "<button type='button' class='btn btn-sm btn-info' onclick=\"modalForm('Products - " . $db->categoryname . "','modal-lg','" . getURL('category/products/' . encrypting($db->id)) . "',{identifier: this})\"><i class='bx bx-package'></i></button>";

            $btn_edit = "<button type='button' class='btn btn-sm btn-warning' onclick=\"modalForm('Update Category - " . $db->categoryname . "', 'modal-lg', '" . getURL('category/form/' . encrypting($db->id)) . "', {identifier: this})\"><i class='bx bx-edit-alt'></i></button>";

            $btn_hapus = "<button type='button' class='btn btn-sm btn-danger' onclick=\"modalDelete('Delete Category - " . $db->categoryname . "', {'link':'" . getURL('category/delete') . "', 'id':'" . encrypting($db->id) . "', 'pagetype':'table'})\"><i class='bx bx-trash'></i></button>";

            $foto_category = !empty($db->filepath)
                ? "<img src='" . htmlspecialchars($db->filepath) . "' alt='foto category' width='50' style='border-radius: 50%; object-fit: cover;'>"
                : "No image";

            return [
                $no,
                $db->categoryname,
                $db->description,
                $foto_category,
                $db->createdby_username,
                $db->createddate,
                $db->updatedby_username,
                $db->updateddate,
                "<div style='display:flex;align-items:center;justify-content:center;'>$btn_products&nbsp;$btn_edit&nbsp;$btn_hapus</div>"
            ];
        });

        return $table;
    }

    public function datatable()
    {
        $datatable = Datatables::method(
            [MCategory::class, 'datatable'],
            'searchable'
        );

        $datatable->setParams([null]);

        $table = $datatable->make();

        $table = $this->formatCategoryRows($table);

        $table->toJson();
    }

    public function datatableByCreator()
    {
        $createdby = $this->request->getPost('createdby');

        $datatable = Datatables::method(
            [MCategory::class, 'datatable'],
            'searchable'
        );

        $datatable->setParams([$createdby]);

        $table = $datatable->make();

        $table = $this->formatCategoryRows($table);

        $table->toJson();
    }

    public function datatableProduct($categoryid)
    {
        $categoryid = decrypting($categoryid);

        $datatable = Datatables::method(
            [MProduct::class, 'datatableByCategory'],
            'searchableByCategory'
        );

        $datatable->setParams([$categoryid]);

        $table = $datatable->make();

        $table->updateRow(function ($db, $no) {
            $image = !empty($db->filepath)
                ? "<img src='" . base_url($db->filepath) . "' width='60' alt='Product image'>"
                : "No image";

            return [
                $no,
                $db->productname,
                $db->price,
                $db->stock,
                $image
            ];
        });

        $table->toJson();
    }

    public function forms($categoryid = '')
    {
        $form_type = (empty($categoryid) ? 'add' : 'edit');
        $row = [];
        if ($categoryid != '') {
            $categoryid = decrypting($categoryid);
            $row = $this->categoryModel->getOne($categoryid);
        }
        $dt['view'] = view('master/category/v_form', [
            'form_type' => $form_type,
            'row' => $row,
            'id' => $categoryid
        ]);
        $dt['csrfToken'] = csrf_hash();
        echo json_encode($dt);
    }

    public function addData()
    {
        $userId = getSession('userid');
        $categoryname = trim($this->request->getPost('namakategori'));
        $description = trim($this->request->getPost('deskripsi'));
        $filepath = $this->request->getFile('foto');
        $res = array();

        $this->categoryModel->transBegin();
        try {
            if (!$filepath->isValid())
                throw new Exception("filepath tidak valid!");
            if (empty($categoryname))
                throw new Exception("Nama kategori dibutuhkan!");
            if (!preg_match('/^[a-zA-Z0-9\s\-\(\)\&\.,]+$/', $categoryname)) {
                throw new Exception("Nama kategori mengandung karakter yang tidak diperbolehkan! Hanya huruf, angka, spasi, dan tanda - ( ) & . , yang boleh digunakan.");
            }
            if (!empty($this->categoryModel->getByName($categoryname)))
                throw new Exception("Nama kategori sudah terdaftar!");
            if (empty($description))
                throw new Exception("Deskripsi masih kosong!");
            if (!preg_match('/^[a-zA-Z0-9\s\-\(\)\&\.,]+$/', $description)) {
                throw new Exception("Deskripsi mengandung karakter yang tidak diperbolehkan! Hanya huruf, angka, spasi, dan tanda - ( ) & . , yang boleh digunakan.");
            }
            if (empty($userId)) {
                throw new Exception("User session ID tidak ditemukan!");
            }

            log_message('debug', 'CATEGORY USER ID: ' . var_export($userId, true));


            // Validasi ekstensi file
            $allowedExtensions = ['jpg', 'jpeg', 'png'];
            $extension = $filepath->getExtension();
            if (!in_array($extension, $allowedExtensions)) {
                throw new Exception("Format filepath tidak valid, hanya jpg, jpeg, dan png yang diperbolehkan!");
            }

            // Generate nama file unik untuk filepath
            $newName = $filepath->getRandomName();
            $filepath->move('uploads/category/', $newName); // Pindahkan file ke folder uploads/customers/
            $filePath = 'uploads/category/' . $newName; // Path file yang disimpan

            // Simpan data ke database
            $this->categoryModel->store([
                'filepath' => $filePath,
                'categoryname' => $categoryname,
                'description' => $description,
                'createddate' => date('Y-m-d H:i:s'),
                'createdby' => $userId,
                'updateddate' => date('Y-m-d H:i:s'),
                'updatedby' => $userId,
            ]);

            $res = [
                'sukses' => '1',
                'pesan' => 'Sukses menambahkan Customer',
                'dbError' => db_connect()
            ];
            $this->categoryModel->transCommit();
        } catch (Exception $e) {
            $res = [
                'sukses' => '0',
                'pesan' => $e->getMessage(),
                'traceString' => $e->getTraceAsString(),
                'dbError' => db_connect()->error()
            ];
            $this->categoryModel->transRollback();
        }
        $this->categoryModel->transComplete();
        echo json_encode($res);
    }

    public function updateData()
    {
        $userId = getSession('userid');
        $categoryid = $this->request->getPost('categoryid'); // Retrieve category ID from POST data
        $categoryname = $this->request->getPost('namakategori');
        $description = $this->request->getPost('deskripsi');
        $filepath = $this->request->getFile('foto');
        $res = array();

        $this->categoryModel->transBegin();
        try {
            if (empty($categoryid))
                throw new Exception("ID category kosong!");
            if (empty($categoryname))
                throw new Exception("Nama masih kosong!");
            if (!preg_match('/^[a-zA-Z0-9\s\-\(\)\&\.,]+$/', $categoryname)) {
                throw new Exception("Nama kategori mengandung karakter yang tidak diperbolehkan! Hanya huruf, angka, spasi, dan tanda - ( ) & . , yang boleh digunakan.");
            }
            if (!empty($this->categoryModel->getByName($categoryname)))
                throw new Exception("Nama kategori sudah terdaftar!");
            if (empty($description))
                throw new Exception("Deskripsi masih kosong!");
            if (!preg_match('/^[a-zA-Z0-9\s\-\(\)\&\.,]+$/', $description)) {
                throw new Exception("Deskripsi mengandung karakter yang tidak diperbolehkan! Hanya huruf, angka, spasi, dan tanda - ( ) & . , yang boleh digunakan.");
            }

            $data = [
                'categoryname' => $categoryname,
                'description' => $description,
                'updateddate' => date('Y-m-d H:i:s'),
                'updatedby' => $userId,
            ];

            if ($filepath && $filepath->isValid()) {
                // Validasi ekstensi file
                $allowedExtensions = ['jpg', 'jpeg', 'png'];
                $extension = $filepath->getExtension();
                if (!in_array($extension, $allowedExtensions)) {
                    throw new Exception("Format foto tidak valid, hanya jpg, jpeg, dan png yang diperbolehkan!");
                }

                // Hapus file lama jika ada
                $oldFilePath = $this->categoryModel->getOne($categoryid)['filepath'];
                if (file_exists($oldFilePath)) {
                    unlink($oldFilePath);
                }

                // Simpan file baru
                $newName = $filepath->getRandomName();
                $filepath->move('uploads/category/', $newName);
                $data['filepath'] = 'uploads/category/' . $newName;
            }

            $this->categoryModel->edit($data, $categoryid);
            $res = [
                'sukses' => '1',
                'pesan' => 'Sukses update user baru',
                'dbError' => db_connect()
            ];
            $this->db->transCommit();
        } catch (Exception $e) {
            $res = [
                'sukses' => '0',
                'pesan' => $e->getMessage(),
                'traceString' => $e->getTraceAsString(),
                'dbError' => db_connect()->error()
            ];
            $this->db->transRollback();
        }
        $this->db->transComplete();
        echo json_encode($res);
    }

    public function deleteData()
    {
        $customerid = $this->request->getPost('id');
        $res = array();
        $this->db->transBegin();
        try {
            if (empty($customerid))
                throw new Exception("ID Customer tidak ditemukan!");

            $customerid = decrypting($customerid);
            $row = $this->categoryModel->getOne($customerid);

            if (empty($row))
                throw new Exception("User tidak terdaftar di sistem!");

            $this->categoryModel->destroy('id', $customerid);

            $res = [
                'sukses' => '1',
                'pesan' => 'Data berhasil dihapus!',
                'dbError' => db_connect()->error()
            ];
            $this->db->transCommit();
        } catch (Exception $e) {
            $res = [
                'sukses' => '0',
                'pesan' => $e->getMessage(),
                'traceString' => $e->getTraceAsString(),
                'dbError' => db_connect()->error()
            ];
            $this->db->transRollback();
        }
        $this->db->transComplete();
        echo json_encode($res);
    }

    public function products($categoryid)
    {
        $categoryid = decrypting($categoryid);
        $view = view('master/category/v_products', [
            'categoryid' => $categoryid
        ]);

        return $this->response->setJSON([
            'view' => $view,
            'csrfToken' => csrf_hash()
        ]);
    }

    public function getUserOptions()
    {
        $users = db_connect()->table('msuser')
            ->select('userid, username')
            ->orderBy('username', 'ASC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'results' => $users
        ]);
    }

    public function logOut()
    {
        $this->db->transBegin();
        try {
            session()->destroy();
            $res = [
                'sukses' => '1',
                'pesan' => 'Berhasil Logout',
                'link' => ('login/v_login')
            ];
        } catch (Exception $e) {
            $res = [
                'sukses' => '0',
                'pesan' => $e->getMessage(),
                'traceString' => $e->getTraceAsString()
            ];
        }
        $this->db->transComplete();
        echo json_encode($res);
    }
    public function export()
    {
        $createdby = $this->request->getPost('createdby');

        $categories = $this->categoryModel
            ->datatable($createdby)
            ->get()
            ->getResultArray();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['argb' => 'FFFFFFFF'],
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF4CAF50'],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ];


        $dataStyle = [
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ];

        $sheet->setCellValue('A1', 'No')
            ->setCellValue('B1', 'Category Name')
            ->setCellValue('C1', 'Description')
            ->setCellValue('D1', 'Created By')
            ->setCellValue('E1', 'Created Date')
            ->setCellValue('F1', 'Updated By')
            ->setCellValue('G1', 'Updated Date');
        $sheet->getStyle('A1:G1')->applyFromArray($headerStyle);


        foreach (range('A', 'G') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        $row = 2;
        foreach ($categories as $index => $category) {
            $sheet->setCellValue('A' . $row, $index + 1);
            $sheet->setCellValue('B' . $row, $category['categoryname']);
            $sheet->setCellValue('C' . $row, $category['description']);
            $sheet->setCellValue('D' . $row, $category['createdby_username']);
            $sheet->setCellValue('E' . $row, $category['createddate']);
            $sheet->setCellValue('F' . $row, $category['updatedby_username']);
            $sheet->setCellValue('G' . $row, $category['updateddate']);
            $sheet->getStyle('A' . $row . ':G' . $row)->applyFromArray($dataStyle);
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'category.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
    }

    public function formImport()
    {
        $dt['view'] = view('master/category/v_import', []);
        $dt['csrfToken'] = csrf_hash();
        echo json_encode($dt);
    }



    public function importExcel()
    {
        $datas = json_decode($this->request->getPost('datas'), true);
        $res = [];

        if (!is_array($datas)) {
            return $this->response->setJSON([
                'sukses' => '0',
                'err' => 'Invalid Excel data',
                'csrfToken' => csrf_hash()
            ]);
        }

        $this->db->transBegin();

        try {
            $undfhproduct = 0;
            $undfhproductarr = [];

            foreach ($datas as $dt) {

                // Validate category name
                if (
                    !isset($dt[1]) ||
                    trim((string) $dt[1]) === ''
                ) {
                    $undfhproduct++;
                    $undfhproductarr[] = $dt[1] ?? '-';
                    continue;
                }

                // Simpan category
                $categoryData = [
                    'categoryname' => trim($dt[1]),
                    'description' => trim($dt[2] ?? ''),
                    'filepath' => trim($dt[3] ?? ''),
                    'createddate' => date('Y-m-d H:i:s'),
                    'createdby' => getSession('userid'),
                    'updateddate' => date('Y-m-d H:i:s'),
                    'updatedby' => getSession('userid'),
                ];

                $inserted = $this->categoryModel->insert($categoryData);

                if (!$inserted) {
                    throw new Exception('Failed to insert category: ' . $dt[1]);
                }
            }

            $this->db->transCommit();

            $res = [
                'sukses' => '1',
                'undfhproduct' => $undfhproduct,
                'undfhproductarr' => $undfhproductarr
            ];

        } catch (\Throwable $e) {
            $this->db->transRollback();

            $res = [
                'sukses' => '0',
                'err' => $e->getMessage()
            ];
        }

        $res['csrfToken'] = csrf_hash();

        return $this->response->setJSON($res);
    }

    public function exportPdf()
    {
        $categories = $this->categoryModel->findAll();

        $pdf = new Fpdf();
        $pdf->AddPage('L');
        $pdf->SetFont('Arial', 'B', 12);

        // Set header
        $pdf->Cell(10, 10, 'No', 1);
        $pdf->Cell(50, 10, 'Category Name', 1);
        $pdf->Cell(80, 10, 'Description', 1);
        $pdf->Cell(80, 10, 'Created Date', 1);
        $pdf->Cell(80, 10, 'Created By', 1);
        $pdf->Ln();

        // Set data
        $pdf->SetFont('Arial', '', 12);
        $row = 1;
        foreach ($categories as $index => $category) {
            $pdf->Cell(10, 10, $index + 1, 1);
            $pdf->Cell(50, 10, $category['categoryname'], 1);
            $pdf->Cell(80, 10, $category['description'], 1);
            $pdf->Cell(80, 10, $category['createddate'], 1);
            $pdf->Cell(80, 10, $category['createdby'], 1);
            $pdf->Ln();
        }

        // Output the PDF
        $pdf->Output('D', 'category.pdf');
    }

}
