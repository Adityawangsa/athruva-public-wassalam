# Backend Coding Standard V2
**Altruva Enterprise Digital Ecosystem**

Dokumen ini adalah referensi standardisasi implementasi (Best Practices) yang diekstrak dari **Package 1: Authentication V2**. Seluruh implementasi *package* berikutnya wajib mengikuti standar ini untuk menjaga konsistensi, keamanan, dan performa berskala Enterprise.

---

## 1. Standard Folder Structure
Struktur direktori menerapkan pemisahan tanggung jawab (*Separation of Concerns*):
```text
app/
├── Enums/            # Standarisasi nilai statis (ex: OtpPurposeEnum, GenderEnum)
├── Exceptions/       # Domain Custom Exceptions (ex: UnverifiedAccountException)
├── Http/
│   ├── Controllers/  # Entry point request, handling HTTP response (Tipis/Thin)
│   ├── Middleware/   # Filter request (ex: ThrottleOtp)
│   ├── Requests/     # Validasi input (Form Request)
│   └── Resources/    # Transformasi output / API Contract Mapper (Data Transfer Object)
├── Models/           # Eloquent ORM, Relasi, dan Casting
└── Services/         # Business Logic, Database Transaction, dan interaksi Model (Tebal/Fat)
```

---

## 2. Standard Controller Template
**Pola:** *Thin Controller*. 
Tanggung jawab Controller HANYA: 
1. Menerima request (yang sudah divalidasi oleh FormRequest).
2. Memanggil Service Layer.
3. Menangkap *Custom Exceptions*.
4. Mengembalikan Standard JSON Response menggunakan API Resource.

**Template:**
```php
<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\YourCustomDomainException;
use App\Http\Requests\YourFeatureRequest;
use App\Http\Resources\YourFeatureResource;
use App\Services\YourFeatureService;
use Exception;
use Illuminate\Http\JsonResponse;

class YourFeatureController extends Controller
{
    public function __construct(
        private readonly YourFeatureService $yourFeatureService
    ) {}

    public function handleFeature(YourFeatureRequest $request): JsonResponse
    {
        try {
            $data = $this->yourFeatureService->executeLogic($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Proses berhasil dilakukan.',
                'data' => new YourFeatureResource($data),
            ], 200);
            
        } catch (YourCustomDomainException $e) {
            // Tangkap exception domain spesifik untuk error validasi/bisnis yang dapat diprediksi
            return response()->json([
                'success' => false,
                'code' => 'DOMAIN_SPECIFIC_ERROR',
                'message' => $e->getMessage(),
            ], 400); // 400, 403, 404, atau 410 sesuai konteks
            
        } catch (Exception $e) {
            // Fallback untuk unhandled error (Internal Server Error)
            return response()->json([
                'success' => false,
                'code' => 'SERVER_ERROR',
                'message' => 'Terjadi kesalahan sistem.',
            ], 500);
        }
    }
}
```

---

## 3. Standard Service Template
**Pola:** *Fat Service / Domain Logic Layer*.
Tanggung jawab Service:
1. Eksekusi proses bisnis yang rumit.
2. Membungkus mutasi *multiple table* dalam `DB::transaction`.
3. Mengembalikan Model, array mentah, atau scalar value (jangan kembalikan JSON Response).
4. Melempar (*throw*) Custom Domain Exceptions jika aturan bisnis dilanggar.

**Template:**
```php
<?php
declare(strict_types=1);

namespace App\Services;

use App\Exceptions\YourCustomDomainException;
use App\Models\YourModel;
use Illuminate\Support\Facades\DB;

class YourFeatureService
{
    public function __construct(
        private readonly YourModel $yourModel
    ) {}

    public function executeLogic(array $data): YourModel
    {
        // Lempar exception jika kondisi bisnis tidak terpenuhi
        if (! $this->businessConditionMet($data)) {
            throw new YourCustomDomainException('Kondisi bisnis tidak terpenuhi.');
        }

        // Gunakan DB::transaction untuk multi-insert/update atau proses kritikal
        return DB::transaction(function () use ($data) {
            return $this->yourModel->create([
                'field1' => $data['input1'],
                'field2' => $data['input2'],
            ]);
        });
    }
}
```

---

## 4. Standard Form Request Template
Tanggung jawab: Sanitasi dan Validasi Request.
Aturan: Selalu gunakan *type-hints* dan validasi berbasis *Enum* jika memungkinkan.

**Template:**
```php
<?php
declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\YourStatusEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class YourFeatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Ubah jika menggunakan Laravel Policy/Gate
    }

    public function rules(): array
    {
        return [
            'field_string' => ['required', 'string', 'max:100'],
            'field_enum' => ['required', 'string', Rule::enum(YourStatusEnum::class)],
            'field_regex' => ['required', 'string', 'regex:/^[0-9]{16}$/'],
        ];
    }
}
```

---

## 5. Standard API Resource Template
Tanggung jawab: Format Data Output.
Aturan: Konversi object Eloquent menjadi format kunci (key) JSON yang telah disepakati pada *API Contract*.

**Template:**
```php
<?php
declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class YourFeatureResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'camelCaseKey' => $this->db_snake_case_key,
            'computed_id' => 'PREFIX-' . str_pad((string)$this->id, 9, '0', STR_PAD_LEFT),
            'relation' => new NestedResource($this->whenLoaded('relationName')),
        ];
    }
}
```

---

## 6. Standard API Responses
Semua respon API (Success & Error) **WAJIB** mengikuti format *Wrapper* standar ini.

**A. Standard Success Response (200 / 201)**
```json
{
  "success": true,
  "message": "Deskripsi sukses yang user-friendly",
  "data": { ... object / array dari API Resource ... }
}
```

**B. Standard Error Response (400, 401, 403, 404, 500)**
```json
{
  "success": false,
  "code": "SPECIFIC_ERROR_CODE",
  "message": "Deskripsi error yang jelas"
}
```

---

## 7. Standard Transaction Pattern
Gunakan `DB::transaction` secara ketat pada dua kondisi:
1. **Multi-table Mutation**: Ketika operasi menyimpan data ke lebih dari 1 tabel (Contoh: `users` dan `members`). Jika 1 tabel gagal, otomatis di-rollback (Atomic).
2. **Pessimistic Locking**: Ketika mencegah *Race Condition* (TOC/TOU). Wajib menggabungkan `DB::transaction` dengan *query* `->lockForUpdate()`.

**Contoh Pessimistic Locking (Race Condition Prevention):**
```php
DB::transaction(function () use ($identifier) {
    $data = Model::where('identifier', $identifier)
                 ->lockForUpdate() // Kunci baris agar tak bisa dimodifikasi proses paralel
                 ->first();
                 
    $data->update(['status' => 'processed']);
});
```

---

## 8. Standard Security Pattern
1. **Rate Limiting**: Lindungi *endpoint* publik/sensitif (Login, Request OTP, Reset Password) dari serangan *Brute Force* dengan *Middleware Throttle* (Contoh: `throttle.otp`).
2. **Authorization**: Gunakan Token (Sanctum Bearer) via middleware `auth:sanctum`.
3. **Mass Assignment**: Seluruh model wajib mendeklarasikan properti `protected $fillable`.
4. **Validation**: Jangan pernah mempercayai input pengguna. Selalu paksa lewat `FormRequest` (`$request->validated()`).

---

## 9. Event Pattern (Convention)
Kapan menggunakan Event (`Event::dispatch()`)?
- Gunakan Event jika sebuah aksi (seperti *UserRegistered*) memicu banyak proses *side-effect* yang tidak terkait langsung dengan balasan request utama (contoh: Mengirim Email Welcome, Generate Referral Bonus, Menambah Activity Log).

---

## 10. Queue Pattern (Convention)
Kapan menggunakan Queue (`ShouldQueue`)?
- Gunakan Queue untuk *task* eksternal yang memakan waktu lama (*blocking*): Pengiriman Email, Pengiriman OTP via SMS/WA, Interaksi HTTP ke API 3rd-party (Payment Gateway / Midtrans), dan pembuatan dokumen PDF.

---

## 11. Testing Pattern (Convention)
Standar Feature Testing (TDD/BDD):
- Gunakan `$this->postJson()` atau `$this->getJson()` untuk simulasi HTTP.
- Gunakan metode `assertStatus()`, `assertJsonStructure()`, dan `assertJson()` untuk validasi format *Standard Response*.
- Jangan lupa validasi hasil di level basis data menggunakan `assertDatabaseHas()` atau `assertDatabaseMissing()`.
