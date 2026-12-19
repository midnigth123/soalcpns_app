<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\MaterialModel;
use App\Models\MaterialProgressModel;
use App\Services\AnalyticsService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;

class MaterialController extends BaseController
{
    public function index(): string
    {
        $userId       = (int) session()->get('user_id');
        $categorySlug = $this->request->getGet('kategori');
        $categorySlug = is_string($categorySlug) ? trim($categorySlug) : null;

        $categoryModel = new CategoryModel();
        $materialModel = new MaterialModel();
        $progressModel = new MaterialProgressModel();

        $materials = $materialModel->getPublishedWithCategory(null);
        $completed = $progressModel->getCompletedMapForUser($userId);

        foreach ($materials as &$mat) {
            $mat['is_completed'] = isset($completed[(int) $mat['id']]);
            $decoded             = json_decode((string) ($mat['key_points'] ?? ''), true);
            $mat['key_points_list'] = is_array($decoded) ? $decoded : [];
        }
        unset($mat);

        return view('materials/index', [
            'title'          => 'Materi Belajar CPNS',
            'categories'     => $categoryModel->getAllOrdered(),
            'activeCategory' => $categorySlug,
            'materials'      => $materials,
        ]);
    }

    public function show(string $slug): string
    {
        $userId        = (int) session()->get('user_id');
        $materialModel = new MaterialModel();
        $progressModel = new MaterialProgressModel();

        $material = $materialModel->findPublishedBySlug($slug);
        if ($material === null) {
            throw PageNotFoundException::forPageNotFound('Materi tidak ditemukan.');
        }

        $progress = $progressModel
            ->where('user_id', $userId)
            ->where('material_id', (int) $material['id'])
            ->first();

        $decoded = json_decode((string) ($material['key_points'] ?? ''), true);

        return view('materials/show', [
            'title'          => $material['title'],
            'material'       => $material,
            'keyPoints'      => is_array($decoded) ? $decoded : [],
            'isCompleted'    => $progress !== null && (int) $progress['is_completed'] === 1,
        ]);
    }

    public function toggleComplete(int $materialId): ResponseInterface|RedirectResponse
    {
        $userId        = (int) session()->get('user_id');
        $materialModel = new MaterialModel();
        $progressModel = new MaterialProgressModel();

        $material = $materialModel->where('status', 'published')->find($materialId);
        if ($material === null) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(404)->setJSON([
                    'status'    => 'error',
                    'message'   => 'Materi tidak ditemukan.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            return redirect()->back()->with('error', 'Materi tidak ditemukan.');
        }

        $existing = $progressModel
            ->where('user_id', $userId)
            ->where('material_id', $materialId)
            ->first();

        $now          = Time::now('Asia/Jakarta')->toDateTimeString();
        $newCompleted = true;

        if ($existing !== null) {
            $newCompleted = (int) $existing['is_completed'] === 0;
            $progressModel->update((int) $existing['id'], [
                'is_completed' => $newCompleted ? 1 : 0,
                'completed_at' => $newCompleted ? $now : null,
            ]);
        } else {
            $progressModel->insert([
                'user_id'      => $userId,
                'material_id'  => $materialId,
                'is_completed' => 1,
                'completed_at' => $now,
            ]);
        }

        AnalyticsService::invalidateUserCache($userId);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'status'       => 'ok',
                'is_completed' => $newCompleted,
                'csrf_hash'    => csrf_hash(),
            ]);
        }

        return redirect()->back()->with('success', $newCompleted ? 'Materi ditandai selesai dibaca.' : 'Status selesai dibatalkan.');
    }

    public function downloadPdf(string $slug): DownloadResponse
    {
        $materialModel = new MaterialModel();
        $material      = $materialModel->findPublishedBySlug($slug);

        if ($material === null || empty($material['pdf_path'])) {
            throw PageNotFoundException::forPageNotFound('File PDF materi tidak ditemukan.');
        }

        $safeName = basename((string) $material['pdf_path']);
        $fullPath = WRITEPATH . 'uploads/materials/' . $safeName;
        if (! is_file($fullPath)) {
            throw PageNotFoundException::forPageNotFound('File PDF tidak tersedia di server.');
        }

        return $this->response->download($fullPath, null)->setFileName($material['slug'] . '.pdf');
    }
}
