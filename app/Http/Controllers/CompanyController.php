<?php

namespace App\Http\Controllers;

use App\Models\BookingCandidate;
use App\Models\Client;
use App\Models\ClientForm;
use App\Models\Company;
use App\Services\PublicMediaStorage;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\UploadedFile as SymfonyUploadedFile;

class CompanyController extends Controller
{
    private function ensureStaffOrAdmin(): void
    {
        $user = auth()->user();
        if (!$user || $user->isPsikolog()) {
            abort(403, 'Akses ditolak. Hanya Admin dan Staf yang dapat mengelola Daftar Perusahaan.');
        }
    }

    private function validationRules(?int $ignoreId = null): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('companies', 'name')->ignore($ignoreId),
            ],
            'category' => 'required|in:umum,kerja_sama',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:50',
            'address' => 'required|string',
            'nib' => 'nullable|string|max:50',
            'npwp' => 'nullable|string|max:50',
            'pic_name' => 'required|string|max:255',
            'pic_phone' => 'nullable|string|max:50',
            'pic_email' => 'required|email|max:255',
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'remove_avatar' => ['nullable', 'in:0,1'],
        ];
    }

    private function validationMessages(): array
    {
        return [
            'name.required' => 'Nama perusahaan wajib diisi.',
            'name.unique' => 'Nama perusahaan sudah terdaftar di Daftar Perusahaan.',
            'category.required' => 'Kategori perusahaan wajib dipilih.',
            'category.in' => 'Kategori perusahaan harus Umum atau Kerja Sama.',
            'email.required' => 'Email perusahaan wajib diisi.',
            'email.email' => 'Format email perusahaan tidak valid.',
            'phone.required' => 'No. telepon perusahaan wajib diisi.',
            'address.required' => 'Alamat perusahaan wajib diisi.',
            'pic_name.required' => 'Nama PIC perusahaan wajib diisi.',
            'pic_email.required' => 'Email PIC wajib diisi.',
            'pic_email.email' => 'Format email PIC tidak valid.',
            'avatar.uploaded' => 'Upload foto profil perusahaan gagal. Pastikan format file JPG, JPEG, PNG, atau WEBP dan ukuran tidak melebihi batas maksimal (5 MB).',
            'avatar.image' => 'Foto profil perusahaan harus berupa file gambar (JPG, JPEG, PNG, atau WEBP).',
            'avatar.mimes' => 'Format foto profil perusahaan harus JPG, JPEG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto profil perusahaan maksimal 5 MB.',
        ];
    }

    /**
     * Tangkap error upload tingkat PHP (misal melebihi upload_max_filesize) agar pesan berbahasa Indonesia jelas.
     */
    private function checkRawAvatarUploadError(Request $request): ?string
    {
        $rawFile = $request->files->get('avatar');
        if (!($rawFile instanceof SymfonyUploadedFile) || $rawFile->isValid()) {
            return null;
        }

        if (in_array($rawFile->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            $serverMax = ini_get('upload_max_filesize') ?: '2M';
            return 'Ukuran file foto profil melebihi batas unggah server (' . $serverMax . '). Gunakan gambar JPG, JPEG, PNG, atau WEBP dengan ukuran lebih kecil (maks. 5 MB).';
        }

        return 'Upload foto profil perusahaan gagal (' . $rawFile->getErrorMessage() . '). Pastikan file berformat JPG, JPEG, PNG, atau WEBP (maks. 5 MB).';
    }

    /**
     * Proses dan simpan foto profil perusahaan (maks 400x400, transparansi terjaga).
     */
    private function storeOptimizedAvatar(UploadedFile $file): string
    {
        $directory = 'company-avatars';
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
        $srcY = (int) floor(($srcH - $cropSize) / 2);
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
            imagepng($dst, null, 6);
            $ext = 'png';
            $mimeType = 'image/png';
        }
        $binary = ob_get_clean();
        imagedestroy($dst);

        if ($binary === false || $binary === '') {
            return PublicMediaStorage::storeUploadedFile($file, $directory);
        }

        $path = $directory . '/' . Str::random(40) . '.' . $ext;

        return PublicMediaStorage::put($path, $binary, $mimeType);
    }

    /**
     * Siapkan perubahan avatar perusahaan (unggah baru atau hapus) dengan cleanup file lama.
     *
     * @return array{avatar?: ?string, old_to_delete: ?string}
     */
    private function resolveAvatarMutation(Request $request, Company $company): array
    {
        if ($request->hasFile('avatar')) {
            $newPath = $this->storeOptimizedAvatar($request->file('avatar'));

            return [
                'has_change' => true,
                'avatar' => $newPath,
                'old_to_delete' => $company->avatar,
            ];
        }

        if ($request->input('remove_avatar') === '1' && $company->avatar) {
            return [
                'has_change' => true,
                'avatar' => null,
                'old_to_delete' => $company->avatar,
            ];
        }

        return [
            'has_change' => false,
            'avatar' => $company->avatar,
            'old_to_delete' => null,
        ];
    }

    public function index(Request $request)
    {
        $this->ensureStaffOrAdmin();

        $query = Company::query()
            ->withCount([
                'bookings as psychotest_count' => fn ($q) => $q->where('kategori', 'psikotes'),
                'bookingCandidates as candidates_count',
            ]);

        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")
                    ->orWhere('nib', 'like', "%{$s}%")
                    ->orWhere('npwp', 'like', "%{$s}%")
                    ->orWhere('address', 'like', "%{$s}%")
                    ->orWhere('pic_name', 'like', "%{$s}%")
                    ->orWhere('pic_phone', 'like', "%{$s}%")
                    ->orWhere('pic_email', 'like', "%{$s}%");
            });
        }

        if ($request->filled('category') && in_array($request->category, ['umum', 'kerja_sama'], true)) {
            $query->where('category', $request->category);
        }

        $sort = $request->get('sort');
        $direction = $request->get('direction', 'desc');
        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        if (empty($sort)) {
            $query->orderBy('created_at', 'desc')->orderBy('id', 'desc');
        } elseif (in_array($sort, ['id', 'name', 'category', 'email', 'phone', 'pic_name', 'pic_phone', 'pic_email', 'created_at', 'psychotest_count', 'candidates_count'], true)) {
            $query->orderBy($sort, $direction);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $allowedPerPage = [15, 25, 50, 100];
        $perPage = in_array((int) $request->query('per_page'), $allowedPerPage, true) ? (int) $request->query('per_page') : 15;
        $companies = $query->paginate($perPage)->withQueryString();

        return view('companies.company-list-table', compact('companies', 'sort', 'direction'));
    }

    public function store(Request $request)
    {
        $this->ensureStaffOrAdmin();

        $validated = $request->validate($this->validationRules(), $this->validationMessages());

        $company = Company::create([
            'name' => trim($validated['name']),
            'category' => $validated['category'],
            'email' => strtolower(trim($validated['email'])),
            'phone' => trim($validated['phone']),
            'address' => trim($validated['address']),
            'nib' => filled($validated['nib'] ?? null) ? trim($validated['nib']) : null,
            'npwp' => filled($validated['npwp'] ?? null) ? trim($validated['npwp']) : null,
            'pic_name' => trim($validated['pic_name']),
            'pic_phone' => filled($validated['pic_phone'] ?? null) ? trim($validated['pic_phone']) : null,
            'pic_email' => strtolower(trim($validated['pic_email'])),
            'is_active' => true,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Perusahaan baru berhasil ditambahkan.',
                'company' => [
                    'id' => $company->id,
                    'name' => $company->name,
                    'category' => $company->category,
                    'category_label' => $company->category_label,
                    'email' => $company->email,
                    'phone' => $company->phone,
                    'address' => $company->address,
                    'nib' => $company->nib,
                    'npwp' => $company->npwp,
                    'pic_name' => $company->pic_name,
                    'pic_phone' => $company->pic_phone,
                    'pic_email' => $company->pic_email,
                ],
            ], 201);
        }

        return redirect()
            ->route('companies.show', $company)
            ->with('success', 'Perusahaan "' . $company->name . '" berhasil ditambahkan.');
    }

    public function show(Company $company)
    {
        $this->ensureStaffOrAdmin();

        $bookings = $company->bookings()
            ->where('kategori', 'psikotes')
            ->with(['candidates.client', 'serviceItems', 'assignees.user'])
            ->orderByDesc('tanggal_dijadwalkan')
            ->orderByDesc('id')
            ->get();

        $candidates = BookingCandidate::query()
            ->with(['client', 'booking', 'clientForm'])
            ->whereHas('booking', fn ($q) => $q->where('company_id', $company->id))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('companies.company-detail', compact('company', 'bookings', 'candidates'));
    }

    public function update(Request $request, Company $company)
    {
        $this->ensureStaffOrAdmin();

        if ($rawAvatarError = $this->checkRawAvatarUploadError($request)) {
            return redirect()
                ->route('companies.show', ['company' => $company, 'tab' => 'profil'])
                ->withInput()
                ->withErrors(['avatar' => $rawAvatarError]);
        }

        $section = $request->input('_section');
        $allRules = $this->validationRules($company->id);
        $messages = $this->validationMessages();

        if ($section === 'profil') {
            $profileKeys = ['name', 'category', 'email', 'phone', 'address', 'nib', 'npwp', 'avatar', 'remove_avatar'];
            $validated = $request->validate(
                array_intersect_key($allRules, array_flip($profileKeys)),
                $messages
            );

            try {
                $avatarMutation = $this->resolveAvatarMutation($request, $company);
            } catch (RuntimeException $e) {
                return back()->withInput()->withErrors(['avatar' => $e->getMessage()]);
            }

            $oldName = $company->name;
            $newName = trim($validated['name']);

            DB::transaction(function () use ($company, $validated, $oldName, $newName, $avatarMutation) {
                $payload = [
                    'name' => $newName,
                    'category' => $validated['category'],
                    'email' => strtolower(trim($validated['email'])),
                    'phone' => trim($validated['phone']),
                    'address' => trim($validated['address']),
                    'nib' => filled($validated['nib'] ?? null) ? trim($validated['nib']) : null,
                    'npwp' => filled($validated['npwp'] ?? null) ? trim($validated['npwp']) : null,
                ];
                if ($avatarMutation['has_change']) {
                    $payload['avatar'] = $avatarMutation['avatar'];
                }

                $company->update($payload);

                if ($oldName !== $newName) {
                    Client::where('company_name', $oldName)->update(['company_name' => $newName]);
                    ClientForm::where('company_name', $oldName)->update(['company_name' => $newName]);
                }
            });

            if ($avatarMutation['old_to_delete']) {
                PublicMediaStorage::delete($avatarMutation['old_to_delete']);
            }

            return redirect()
                ->route('companies.show', ['company' => $company, 'tab' => 'profil'])
                ->with('success', 'Profil perusahaan "' . $company->name . '" berhasil diperbarui.');
        }

        if ($section === 'pic') {
            $picKeys = ['pic_name', 'pic_phone', 'pic_email'];
            $validated = $request->validate(
                array_intersect_key($allRules, array_flip($picKeys)),
                $messages
            );

            $company->update([
                'pic_name' => trim($validated['pic_name']),
                'pic_phone' => filled($validated['pic_phone'] ?? null) ? trim($validated['pic_phone']) : null,
                'pic_email' => strtolower(trim($validated['pic_email'])),
            ]);

            return redirect()
                ->route('companies.show', ['company' => $company, 'tab' => 'pic'])
                ->with('success', 'Data PIC perusahaan "' . $company->name . '" berhasil diperbarui.');
        }

        $validated = $request->validate($allRules, $messages);
        try {
            $avatarMutation = $this->resolveAvatarMutation($request, $company);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['avatar' => $e->getMessage()]);
        }

        $oldName = $company->name;
        $newName = trim($validated['name']);

        DB::transaction(function () use ($company, $validated, $oldName, $newName, $avatarMutation) {
            $payload = [
                'name' => $newName,
                'category' => $validated['category'],
                'email' => strtolower(trim($validated['email'])),
                'phone' => trim($validated['phone']),
                'address' => trim($validated['address']),
                'nib' => filled($validated['nib'] ?? null) ? trim($validated['nib']) : null,
                'npwp' => filled($validated['npwp'] ?? null) ? trim($validated['npwp']) : null,
                'pic_name' => trim($validated['pic_name']),
                'pic_phone' => filled($validated['pic_phone'] ?? null) ? trim($validated['pic_phone']) : null,
                'pic_email' => strtolower(trim($validated['pic_email'])),
            ];
            if ($avatarMutation['has_change']) {
                $payload['avatar'] = $avatarMutation['avatar'];
            }

            $company->update($payload);

            if ($oldName !== $newName) {
                Client::where('company_name', $oldName)->update(['company_name' => $newName]);
                ClientForm::where('company_name', $oldName)->update(['company_name' => $newName]);
            }
        });

        if ($avatarMutation['old_to_delete']) {
            PublicMediaStorage::delete($avatarMutation['old_to_delete']);
        }

        return redirect()
            ->route('companies.show', ['company' => $company, 'tab' => 'profil'])
            ->with('success', 'Data perusahaan "' . $company->name . '" berhasil diperbarui.');
    }

    public function destroy(Request $request, Company $company)
    {
        if (!auth()->user() || !auth()->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat menghapus data perusahaan.');
        }

        if ($company->bookings()->exists()) {
            return back()->with('error', 'Perusahaan tidak dapat dihapus karena sudah memiliki riwayat layanan psikotes.');
        }

        $request->validate([
            'audit_reason' => 'required|string|min:5|max:500',
        ], [
            'audit_reason.required' => 'Alasan penghapusan perusahaan wajib diisi minimal 5 karakter untuk pencatatan audit.',
            'audit_reason.min' => 'Alasan penghapusan perusahaan minimal 5 karakter.',
        ]);

        $name = $company->name;
        $company->delete();

        return redirect()
            ->route('companies.index')
            ->with('success', 'Perusahaan "' . $name . '" berhasil dihapus.');
    }
}
