<?php

namespace App\Http\Controllers;

use App\Models\Counselor;
use App\Models\UserActivityLog;
use App\Services\PublicMediaStorage;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\UploadedFile as SymfonyUploadedFile;

class CounselorController extends Controller
{
    /**
     * Tangkap error upload tingkat PHP agar pesan selalu berbahasa Indonesia.
     */
    private function checkRawPhotoUploadError(Request $request): ?string
    {
        $rawFile = $request->files->get('photo');
        if (!($rawFile instanceof SymfonyUploadedFile) || $rawFile->isValid()) {
            return null;
        }

        if (in_array($rawFile->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            $serverMax = ini_get('upload_max_filesize') ?: '2M';
            return 'Ukuran file foto profil melebihi batas unggah server (' . $serverMax . '). Gunakan gambar JPG, JPEG, PNG, atau WEBP dengan ukuran lebih kecil (maks. 5 MB).';
        }

        return 'Upload foto profil gagal (' . $rawFile->getErrorMessage() . '). Pastikan file berformat JPG, JPEG, PNG, atau WEBP (maks. 5 MB).';
    }

    /**
     * Optimasi foto profil psikolog (1:1 maks 400x400, menjaga fokus area wajah).
     */
    private function storeOptimizedPhoto(UploadedFile $file): string
    {
        $directory = 'counselors/photos';
        if (!extension_loaded('gd')) {
            return PublicMediaStorage::storeUploadedFile($file, $directory);
        }

        $raw = @file_get_contents($file->getRealPath());
        $src = $raw !== false ? @imagecreatefromstring($raw) : false;
        if (!$src) {
            return PublicMediaStorage::storeUploadedFile($file, $directory);
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW <= 0 || $srcH <= 0) {
            imagedestroy($src);
            return PublicMediaStorage::storeUploadedFile($file, $directory);
        }

        $cropSize = min($srcW, $srcH);
        $srcX = (int) floor(($srcW - $cropSize) / 2);
        $srcY = (int) floor(($srcH - $cropSize) * 0.15);
        $dstSize = min($cropSize, 400);

        $dst = imagecreatetruecolor($dstSize, $dstSize);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
        imagefilledrectangle($dst, 0, 0, $dstSize, $dstSize, $transparent);

        imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, $dstSize, $dstSize, $cropSize, $cropSize);
        imagedestroy($src);

        ob_start();
        if (function_exists('imagewebp')) {
            imagewebp($dst, null, 92);
            $ext = 'webp';
            $mimeType = 'image/webp';
        } else {
            imagejpeg($dst, null, 92);
            $ext = 'jpg';
            $mimeType = 'image/jpeg';
        }
        $binary = ob_get_clean();
        imagedestroy($dst);

        if ($binary === false || $binary === '') {
            return PublicMediaStorage::storeUploadedFile($file, $directory);
        }

        $path = $directory . '/' . Str::random(40) . '.' . $ext;

        return PublicMediaStorage::put($path, $binary, $mimeType);
    }
    public function index(Request $request)
    {
        $query = Counselor::query()->withCount(['pairings']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('specialization', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('country', 'like', "%{$search}%")
                  ->orWhere('province', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%")
                  ->orWhere('sipp_number', 'like', "%{$search}%")
                  ->orWhere('str_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $sort = $request->get('sort');
        $direction = $request->get('direction', 'desc');

        if (empty($sort)) {
            $query->orderBy('counselors.created_at', 'desc');
        } elseif (in_array($sort, ['id', 'name', 'specialization', 'status', 'created_at', 'phone', 'email'])) {
            $query->orderBy('counselors.' . $sort, $direction);
        } else {
            $query->orderBy('counselors.created_at', $direction);
        }

        $counselors = $query->get();

        return view('counselors.counselor-directory-table', compact('counselors', 'sort', 'direction'));
    }

    public function show(Counselor $counselor)
    {
        $counselor->load('user:id,name,email,role,counselor_id,employee_id,gender');

        $counselingBookings = $counselor->counselingBookings()
            ->where('kategori', 'konseling')
            ->with(['client:id,name,counseling_type'])
            ->orderByDesc('tanggal_dijadwalkan')
            ->orderByDesc('id')
            ->get();

        $psychotestCandidates = $counselor->assignedCandidates()
            ->with(['booking.company:id,name', 'booking.client:id,name', 'client:id,name'])
            ->whereHas('booking', fn ($q) => $q->where('kategori', 'psikotes'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $activityLogs = collect();
        if ($counselor->user) {
            $activityLogs = UserActivityLog::query()
                ->where('user_id', $counselor->user->id)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(100)
                ->get();
        }

        return view('counselors.counselor-detail', compact(
            'counselor',
            'counselingBookings',
            'psychotestCandidates',
            'activityLogs'
        ));
    }

    public function create()
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat menambah data Psikolog.');
        }

        return view('counselors.counselor-create-form');
    }

    public function store(Request $request)
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat menambah data Psikolog.');
        }

        if ($rawError = $this->checkRawPhotoUploadError($request)) {
            return back()->withInput()->withErrors(['photo' => $rawError]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'gender' => 'nullable|in:l,p',
            'birth_place' => 'nullable|string|max:120',
            'birth_date' => 'nullable|date',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'phone' => 'nullable|string|max:15|regex:/^[0-9]+$/',
            'email' => 'nullable|email|max:255',
            'country' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'specialization' => 'nullable|string|max:255',
            'sipp_number' => 'nullable|string|max:100',
            'str_number' => 'nullable|string|max:100',
            'status' => 'required|in:active,inactive',
            'nip' => 'nullable|string|max:60',
            'notes' => 'nullable|string',
        ], [
            'name.required' => 'Nama psikolog wajib diisi.',
            'gender.in' => 'Pilihan jenis kelamin tidak valid.',
            'birth_date.date' => 'Format tanggal lahir tidak valid.',
            'phone.max' => 'Nomor telepon maksimal 15 digit.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'email.email' => 'Format email psikolog tidak valid.',
            'photo.uploaded' => 'Upload foto profil gagal. Pastikan format JPG, JPEG, PNG, atau WEBP dan ukuran maksimal 5 MB.',
            'photo.image' => 'Foto profil harus berupa gambar (JPG, JPEG, PNG, atau WEBP).',
            'photo.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto profil maksimal 5 MB.',
        ]);

        if ($request->hasFile('photo')) {
            try {
                $validated['photo'] = $this->storeOptimizedPhoto($request->file('photo'));
            } catch (RuntimeException $e) {
                return back()->withInput()->withErrors(['photo' => $e->getMessage()]);
            }
        }

        $counselor = Counselor::create($validated);

        return redirect()->route('counselors.show', $counselor)->with('success', 'Psikolog "' . $counselor->name . '" berhasil ditambahkan.');
    }

    public function edit(Counselor $counselor)
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat mengubah data Psikolog.');
        }

        return redirect()->route('counselors.show', ['counselor' => $counselor, 'tab' => 'profil']);
    }

    public function update(Request $request, Counselor $counselor)
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat mengubah data Psikolog.');
        }

        if ($rawError = $this->checkRawPhotoUploadError($request)) {
            return redirect()
                ->route('counselors.show', ['counselor' => $counselor, 'tab' => 'profil'])
                ->withInput()
                ->withErrors(['photo' => $rawError]);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'gender' => 'nullable|in:l,p',
            'birth_place' => 'nullable|string|max:120',
            'birth_date' => 'nullable|date',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'phone' => 'nullable|string|max:15|regex:/^[0-9]+$/',
            'email' => 'nullable|email|max:255',
            'country' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'specialization' => 'nullable|string|max:255',
            'sipp_number' => 'nullable|string|max:100',
            'str_number' => 'nullable|string|max:100',
            'status' => 'sometimes|required|in:active,inactive',
            'nip' => 'nullable|string|max:60',
            'notes' => 'nullable|string',
        ], [
            'name.required' => 'Nama psikolog wajib diisi.',
            'gender.in' => 'Pilihan jenis kelamin tidak valid.',
            'birth_date.date' => 'Format tanggal lahir tidak valid.',
            'phone.max' => 'Nomor telepon maksimal 15 digit.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'email.email' => 'Format email psikolog tidak valid.',
            'photo.uploaded' => 'Upload foto profil gagal. Pastikan format JPG, JPEG, PNG, atau WEBP dan ukuran maksimal 5 MB.',
            'photo.image' => 'Foto profil harus berupa gambar (JPG, JPEG, PNG, atau WEBP).',
            'photo.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto profil maksimal 5 MB.',
        ]);

        if ($request->boolean('remove_photo')) {
            PublicMediaStorage::delete($counselor->photo);
            $validated['photo'] = null;
        }

        if ($request->hasFile('photo')) {
            try {
                $newPhotoPath = $this->storeOptimizedPhoto($request->file('photo'));
            } catch (RuntimeException $e) {
                return redirect()
                    ->route('counselors.show', ['counselor' => $counselor, 'tab' => 'profil'])
                    ->withInput()
                    ->withErrors(['photo' => $e->getMessage()]);
            }

            PublicMediaStorage::delete($counselor->photo);
            $validated['photo'] = $newPhotoPath;
        }

        $counselor->update($validated);

        if ($counselor->user) {
            $userUpdates = array_filter([
                'name' => $validated['name'] ?? null,
                'phone' => $validated['phone'] ?? null,
            ], fn ($v) => !is_null($v));

            if (array_key_exists('nip', $validated)) {
                $userUpdates['employee_id'] = filled($validated['nip']) ? trim((string) $validated['nip']) : null;
            }

            if (array_key_exists('gender', $validated)) {
                $userUpdates['gender'] = filled($validated['gender']) ? $validated['gender'] : null;
            }

            if (!empty($validated['email']) && !\App\Models\User::where('email', $validated['email'])->where('id', '!=', $counselor->user->id)->exists()) {
                $userUpdates['email'] = $validated['email'];
            }

            if (!empty($userUpdates)) {
                $counselor->user->update($userUpdates);
            }
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data psikolog berhasil diperbarui.',
                'status' => $counselor->status,
            ]);
        }

        return redirect()
            ->route('counselors.show', ['counselor' => $counselor, 'tab' => 'profil'])
            ->with('success', 'Profil psikolog "' . $counselor->name . '" berhasil diperbarui.');
    }

    public function destroy(Counselor $counselor)
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat menghapus data Psikolog.');
        }

        $name = $counselor->name;
        PublicMediaStorage::delete($counselor->photo);
        \App\Models\User::where('counselor_id', $counselor->id)->update(['counselor_id' => null]);

        $counselor->delete();
        return redirect()->route('counselors.index')->with('success', 'Psikolog "' . $name . '" berhasil dihapus.');
    }
}
