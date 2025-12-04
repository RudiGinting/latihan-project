<?php

namespace App\Http\Controllers\App\RegisSemi;

use App\Http\Controllers\Controller;
use App\Models\BookSubmission;
use App\Models\SubmissionLog;
use App\Models\BookReviewer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class RegisSemiController extends Controller
{
    // Helper untuk mendapatkan User ID (Login atau .env)
    private function getUserId()
    {
        $id = Auth::id() ?? env('DEV_DEFAULT_USER_ID');
        if (!$id) {
            abort(403, 'User ID tidak ditemukan. Pastikan Anda login atau set DEV_DEFAULT_USER_ID di file .env');
        }
        return $id;
    }

    // Menampilkan daftar pengajuan masuk (Inbox LPPM)
    public function index()
    {
        // Ambil semua pengajuan yang SUDAH dikirim dosen (Bukan Draft)
        $submissions = BookSubmission::with('user')
            ->where('status', '!=', 'DRAFT')
            ->orderBy('created_at', 'desc')
            ->get();

        $mappedData = $submissions->map(function ($item) {
            return [
                'id' => $item->id,
                'judul' => $item->title,
                'nama_dosen' => $item->user->name ?? 'Unknown User',
                'tanggal_pengajuan' => $item->created_at->format('d M Y'),
                'status' => $item->status,
                'status_label' => $this->formatStatusLabel($item->status),
            ];
        });

        return Inertia::render('app/RegisSemi/Index', [
            'pageName' => 'Daftar Penghargaan Masuk',
            'submissions' => $mappedData,
        ]);
    }

    public function show($id)
    {
        $book = BookSubmission::with(['authors', 'user'])->findOrFail($id);

        return Inertia::render('app/RegisSemi/Detail', [
            'pageName' => 'Detail Verifikasi Buku',
            'book' => [
                'id' => $book->id,
                'title' => $book->title,
                'isbn' => $book->isbn,
                'publisher' => $book->publisher,
                'drive_link' => json_decode($book->drive_link),
                'status_label' => $book->status,
                'dosen' => $book->user->name ?? 'Dosen Tidak Ditemukan',
            ]
        ]);
    }

    public function invite($id)
    {
        $book = BookSubmission::findOrFail($id);

        // Ambil semua User (Dosen) KECUALI pengusul buku itu sendiri
        $users = User::where('id', '!=', $book->user_id)
            ->orderBy('name', 'asc')
            ->get()
            ->map(function ($user) use ($book) {
                // Cek apakah user ini sudah pernah diundang
                $isInvited = BookReviewer::where('book_submission_id', $book->id)
                    ->where('user_id', $user->id) // Pastikan kolom di DB adalah user_id
                    ->exists();

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'initial' => substr($user->name, 0, 2),
                    'is_invited' => $isInvited
                ];
            });

        return Inertia::render('app/RegisSemi/Invite', [
            'book' => $book,
            'availableReviewers' => $users
        ]);
    }

    public function storeInvite(Request $request, $id)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        BookReviewer::create([
            'book_submission_id' => $id,
            'user_id' => $request->user_id,
            'status' => 'PENDING',
        ]);

        return redirect()->back()->with('success', 'Reviewer berhasil diundang.');
    }

    public function approve(Request $request, $id)
    {
        $userId = $this->getUserId(); // Pakai helper dinamis

        $request->validate([
            'amount' => 'required|numeric|min:0',
        ]);

        $book = BookSubmission::findOrFail($id);

        DB::transaction(function () use ($book, $request, $userId) {
            $book->update([
                'status' => 'APPROVED_CHIEF',
                'approved_amount' => $request->amount,
            ]);

            SubmissionLog::create([
                'book_submission_id' => $book->id,
                'user_id' => $userId,
                'action' => 'APPROVE',
                'note' => 'Pengajuan disetujui oleh Ketua LPPM. Menunggu pencairan HRD.'
            ]);
        });

        return redirect()->route('regis-semi.index')
            ->with('success', 'Pengajuan berhasil disetujui.');
    }

    public function reject(Request $request, $id)
    {
        $userId = $this->getUserId(); // Pakai helper dinamis

        $request->validate([
            'note' => 'required|string|max:500',
        ]);

        $book = BookSubmission::findOrFail($id);

        DB::transaction(function () use ($book, $request, $userId) {
            $book->update([
                'status' => 'REJECTED',
            ]);

            SubmissionLog::create([
                'book_submission_id' => $book->id,
                'user_id' => $userId,
                'action' => 'REJECT',
                'note' => $request->note
            ]);
        });

        return redirect()->route('regis-semi.index')
            ->with('success', 'Pengajuan dikembalikan ke Dosen.');
    }

    private function formatStatusLabel($status)
    {
        return match ($status) {
            'SUBMITTED' => 'Menunggu Verifikasi',
            'VERIFIED_STAFF' => 'Review Ketua',
            'APPROVED_CHIEF' => 'Disetujui (Ke HRD)',
            'PAID' => 'Selesai (Cair)',
            'REJECTED' => 'Ditolak/Revisi',
            default => $status,
        };
    }
}