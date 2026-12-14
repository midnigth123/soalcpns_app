<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use App\Models\MaterialModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class MaterialController extends BaseController
{
    public function index(): string
    {
        $materialModel = new MaterialModel();

        return view('admin/materials/index', [
            'title'     => 'Kelola Materi Belajar',
            'materials' => $materialModel->getAllWithCategory(),
        ]);
    }

    public function create(): string
    {
        $categoryModel = new CategoryModel();

        return view('admin/materials/form', [
            'title'      => 'Tambah Materi Belajar',
            'categories' => $categoryModel->getAllOrdered(),
            'material'   => null,
            'action'     => site_url('admin/materials/store'),
        ]);
    }

    public function store(): RedirectResponse
    {
        $rules = [
            'category_id'       => 'required|is_natural_no_zero',
            'title'             => 'required|min_length[3]|max_length[200]',
            'summary'           => 'permit_empty|max_length[2000]',
            'content'           => 'required|min_length[10]',
            'estimated_minutes' => 'permit_empty|is_natural_no_zero',
            'sort_order'        => 'required|is_natural_no_zero',
            'status'            => 'required|in_list[draft,published]',
            'pdf_file'          => 'permit_empty|uploaded[pdf_file]|ext_in[pdf_file,pdf]|max_size[pdf_file,5120]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $materialModel = new MaterialModel();
        $title         = trim((string) $this->request->getPost('title'));
        $slug          = $this->generateUniqueSlug($materialModel, $title);
        $pdfPath       = $this->handlePdfUpload();

        $materialModel->insert([
            'category_id'       => (int) $this->request->getPost('category_id'),
            'title'             => $title,
            'slug'              => $slug,
            'summary'           => trim((string) $this->request->getPost('summary')),
            'key_points'        => $this->parseKeyPoints((string) $this->request->getPost('key_points_text')),
            'content'           => $this->sanitizeHtml((string) $this->request->getPost('content')),
            'pdf_path'          => $pdfPath,
            'estimated_minutes' => max(1, (int) ($this->request->getPost('estimated_minutes') ?: 10)),
            'sort_order'        => (int) $this->request->getPost('sort_order'),
            'status'            => (string) $this->request->getPost('status'),
        ]);

        return redirect()->to('/admin/materials')->with('success', 'Materi belajar berhasil ditambahkan.');
    }

    public function edit(int $id): string
    {
        $materialModel = new MaterialModel();
        $categoryModel = new CategoryModel();
        $material      = $materialModel->find($id);

        if ($material === null) {
            throw PageNotFoundException::forPageNotFound('Materi tidak ditemukan.');
        }

        $decoded = json_decode((string) ($material['key_points'] ?? ''), true);
        $material['key_points_text'] = is_array($decoded) ? implode("\n", $decoded) : '';

        return view('admin/materials/form', [
            'title'      => 'Edit Materi Belajar',
            'categories' => $categoryModel->getAllOrdered(),
            'material'   => $material,
            'action'     => site_url('admin/materials/' . $id . '/update'),
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $materialModel = new MaterialModel();
        $material      = $materialModel->find($id);

        if ($material === null) {
            throw PageNotFoundException::forPageNotFound('Materi tidak ditemukan.');
        }

        $rules = [
            'category_id'       => 'required|is_natural_no_zero',
            'title'             => 'required|min_length[3]|max_length[200]',
            'summary'           => 'permit_empty|max_length[2000]',
            'content'           => 'required|min_length[10]',
            'estimated_minutes' => 'permit_empty|is_natural_no_zero',
            'sort_order'        => 'required|is_natural_no_zero',
            'status'            => 'required|in_list[draft,published]',
            'pdf_file'          => 'permit_empty|uploaded[pdf_file]|ext_in[pdf_file,pdf]|max_size[pdf_file,5120]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $title = trim((string) $this->request->getPost('title'));
        $slug  = $title !== $material['title']
            ? $this->generateUniqueSlug($materialModel, $title, $id)
            : $material['slug'];

        $newPdf  = $this->handlePdfUpload();
        $pdfPath = $newPdf ?? ($material['pdf_path'] ?? null);

        $materialModel->update($id, [
            'category_id'       => (int) $this->request->getPost('category_id'),
            'title'             => $title,
            'slug'              => $slug,
            'summary'           => trim((string) $this->request->getPost('summary')),
            'key_points'        => $this->parseKeyPoints((string) $this->request->getPost('key_points_text')),
            'content'           => $this->sanitizeHtml((string) $this->request->getPost('content')),
            'pdf_path'          => $pdfPath,
            'estimated_minutes' => max(1, (int) ($this->request->getPost('estimated_minutes') ?: 10)),
            'sort_order'        => (int) $this->request->getPost('sort_order'),
            'status'            => (string) $this->request->getPost('status'),
        ]);

        return redirect()->to('/admin/materials')->with('success', 'Materi belajar berhasil diperbarui.');
    }

    public function delete(int $id): RedirectResponse
    {
        $materialModel = new MaterialModel();
        $materialModel->delete($id);

        return redirect()->to('/admin/materials')->with('success', 'Materi belajar berhasil dihapus.');
    }

    private function parseKeyPoints(string $raw): string
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: [])));

        return json_encode($lines, JSON_UNESCAPED_UNICODE) ?: '[]';
    }

    private function sanitizeHtml(string $html): string
    {
        return strip_tags($html, '<p><br><b><strong><i><em><u><ul><ol><li><h3><h4><h5><h6><code><pre><blockquote><table><thead><tbody><tr><th><td>');
    }

    private function handlePdfUpload(): ?string
    {
        $file = $this->request->getFile('pdf_file');
        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }

        $uploadDir = WRITEPATH . 'uploads/materials';
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($uploadDir, $newName);

        return $newName;
    }

    private function generateUniqueSlug(MaterialModel $model, string $title, ?int $ignoreId = null): string
    {
        helper('text');
        $base = url_title($title, '-', true);
        if ($base === '') {
            $base = 'materi-' . time();
        }

        $slug    = $base;
        $counter = 1;

        while (true) {
            $builder = $model->where('slug', $slug);
            if ($ignoreId !== null) {
                $builder->where('id !=', $ignoreId);
            }
            if ($builder->countAllResults() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $counter++;
        }
    }
}
