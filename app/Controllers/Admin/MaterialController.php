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
        if (! $this->validate($this->materialRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $materialModel = new MaterialModel();
        $title         = trim((string) $this->request->getPost('title'));
        $slug          = $this->generateUniqueSlug($materialModel, $title);

        try {
            $pdfPath = $this->handlePdfUpload();
        } catch (\RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        $insertedId = $materialModel->insert([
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
        ], true);

        if (! $insertedId) {
            if ($pdfPath !== null) {
                $this->removeMaterialPdfFile($pdfPath);
            }
            return redirect()->back()->withInput()->with('error', 'Gagal menambahkan materi belajar.');
        }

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

        if (! $this->validate($this->materialRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $title = trim((string) $this->request->getPost('title'));
        $slug  = $title !== $material['title']
            ? $this->generateUniqueSlug($materialModel, $title, $id)
            : $material['slug'];

        try {
            $newPdf = $this->handlePdfUpload();
        } catch (\RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
        $oldPdf  = $material['pdf_path'] ?? null;
        $pdfPath = $newPdf ?? $oldPdf;

        $updated = $materialModel->update($id, [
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

        if (! $updated) {
            if ($newPdf !== null) {
                $this->removeMaterialPdfFile($newPdf);
            }
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui materi belajar.');
        }

        if ($newPdf !== null && ! empty($oldPdf) && basename((string) $oldPdf) !== basename($newPdf)) {
            $this->removeMaterialPdfFile((string) $oldPdf);
        }

        return redirect()->to('/admin/materials')->with('success', 'Materi belajar berhasil diperbarui.');
    }

    public function delete(int $id): RedirectResponse
    {
        $materialModel = new MaterialModel();
        $material      = $materialModel->find($id);

        if ($material === null) {
            return redirect()->to('/admin/materials')->with('error', 'Materi belajar tidak ditemukan.');
        }

        if (! $materialModel->delete($id)) {
            return redirect()->to('/admin/materials')->with('error', 'Gagal menghapus materi belajar.');
        }

        if (! empty($material['pdf_path'])) {
            $this->removeMaterialPdfFile((string) $material['pdf_path']);
        }

        return redirect()->to('/admin/materials')->with('success', 'Materi belajar berhasil dihapus.');
    }

    private function removeMaterialPdfFile(string $filename): void
    {
        $safeName = basename($filename);
        if ($safeName === '') {
            return;
        }
        $fullPath = WRITEPATH . 'uploads/materials/' . $safeName;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private function parseKeyPoints(string $raw): string
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: [])));

        return json_encode($lines, JSON_UNESCAPED_UNICODE) ?: '[]';
    }

    private function sanitizeHtml(string $html): string
    {
        $stripped = strip_tags($html, '<p><br><b><strong><i><em><u><ul><ol><li><h3><h4><h5><h6><code><pre><blockquote><table><thead><tbody><tr><th><td>');
        if ($stripped === '' || ! class_exists(\DOMDocument::class)) {
            return $stripped;
        }

        $prev = libxml_use_internal_errors(true);
        $dom  = new \DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="__sanitize_root">' . $stripped . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $allowedAttrs = [
            'td' => ['colspan', 'rowspan'],
            'th' => ['colspan', 'rowspan'],
        ];

        $root = $dom->getElementById('__sanitize_root');
        if ($root === null) {
            return strip_tags($stripped);
        }

        foreach ($root->getElementsByTagName('*') as $node) {
            if (! $node instanceof \DOMElement || ! $node->hasAttributes()) {
                continue;
            }
            $tag   = strtolower($node->tagName);
            $keep  = $allowedAttrs[$tag] ?? [];
            $names = [];
            foreach ($node->attributes as $attr) {
                $names[] = $attr->name;
            }
            foreach ($names as $attrName) {
                if (! in_array(strtolower($attrName), $keep, true)) {
                    $node->removeAttribute($attrName);
                }
            }
        }

        $clean = '';
        foreach ($root->childNodes as $child) {
            $clean .= $dom->saveHTML($child);
        }

        return $clean;
    }

    private function materialRules(): array
    {
        return [
            'category_id'       => 'required|is_natural_no_zero|is_not_unique[categories.id]',
            'title'             => 'required|min_length[3]|max_length[200]',
            'summary'           => 'permit_empty|max_length[2000]',
            'content'           => 'required|min_length[10]',
            'estimated_minutes' => 'permit_empty|is_natural_no_zero',
            'sort_order'        => 'required|is_natural_no_zero',
            'status'            => 'required|in_list[draft,published]',
            'pdf_file'          => 'permit_empty|uploaded[pdf_file]|ext_in[pdf_file,pdf]|mime_in[pdf_file,application/pdf]|max_size[pdf_file,5120]',
        ];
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
        if (! $file->move($uploadDir, $newName)) {
            throw new \RuntimeException('Gagal menyimpan file PDF materi ke server.');
        }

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
