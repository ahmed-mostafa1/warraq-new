<?php

namespace App\Imports;

use App\Models\Member;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Row;
use Maatwebsite\Excel\Validators\Failure;

class MembersImport implements OnEachRow, WithHeadingRow, SkipsOnFailure, SkipsEmptyRows
{
    use SkipsFailures;

    public const COLUMNS = [
        'name',
        'national_id',
        'gender',
        'dob',
        'phone',
        'address',
        'unit',
        'membership_type',
        'status',
        'financial_support',
        'notes',
    ];

    protected int $inserted = 0;

    protected int $updated = 0;

    protected array $detailedFailures = [];

    protected array $warnings = [];

    protected array $seenNationalIds = [];

    public function onRow(Row $row): void
    {
        $rowNumber = $row->getIndex();
        $raw = $row->toArray();

        $normalized = $this->normalizeRow($raw);

        $existing = null;
        if (! empty($normalized['national_id']) && is_string($normalized['national_id'])) {
            $existing = Member::where('national_id', $normalized['national_id'])->first();
        }

        $validator = Validator::make(
            $normalized,
            $this->rules($existing?->id),
            [],
            $this->attributes()
        );

        if ($validator->fails()) {
            $this->recordFailure($rowNumber, $validator->errors()->keys(), $validator->errors()->all(), $normalized);

            return;
        }

        if (! empty($normalized['national_id'])) {
            $key = strtolower((string) $normalized['national_id']);
            if (isset($this->seenNationalIds[$key])) {
                $this->recordFailure(
                    $rowNumber,
                    ['national_id'],
                    ['Duplicate national_id within import file.'],
                    $normalized
                );

                return;
            }
            $this->seenNationalIds[$key] = true;
        }

        $payload = Arr::only($normalized, self::COLUMNS);

        if ($payload['financial_support'] === null) {
            $payload['financial_support'] = false;
        }

        if ($existing) {
            $existing->fill($payload);
            $existing->save();
            $this->updated++;
        } else {
            Member::create($payload);
            $this->inserted++;
        }
    }

    public function getInsertedCount(): int
    {
        return $this->inserted;
    }

    public function getUpdatedCount(): int
    {
        return $this->updated;
    }

    public function getFailureCount(): int
    {
        return count($this->detailedFailures);
    }

    public function getFailures(): array
    {
        return $this->detailedFailures;
    }

    public function getWarnings(): array
    {
        return $this->warnings;
    }

    protected function rules(?int $currentMemberId): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'national_id' => [
                'nullable',
                'string',
                Rule::unique('members', 'national_id')->ignore($currentMemberId),
            ],
            'gender' => ['nullable', 'in:male,female'],
            'dob' => ['nullable', 'date', 'before_or_equal:today'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'unit' => ['nullable', 'string'],
            'membership_type' => ['nullable', 'string'],
            'status' => ['required', 'in:active,inactive'],
            'financial_support' => ['boolean'],
            'notes' => ['nullable', 'string'],
        ];
    }

    protected function attributes(): array
    {
        return [
            'national_id' => 'national_id',
            'membership_type' => 'membership_type',
            'financial_support' => 'financial_support',
        ];
    }

    protected function normalizeRow(array $row): array
    {
        $normalized = [];

        foreach (self::COLUMNS as $column) {
            $value = $row[$column] ?? null;

            if (is_string($value)) {
                $value = preg_replace('/\s+/u', ' ', trim($value));
                if ($value === '') {
                    $value = null;
                }
            }

            $normalized[$column] = $value;
        }

        $normalized['gender'] = $this->normalizeGender($normalized['gender']);
        $normalized['status'] = $this->normalizeStatus($normalized['status']);
        $normalized['dob'] = $this->normalizeDate($normalized['dob']);

        [$boolValue, $isValidBool] = $this->normalizeBoolean($normalized['financial_support']);
        $normalized['financial_support'] = $isValidBool ? $boolValue : $normalized['financial_support'];

        if ($normalized['financial_support'] === null) {
            $normalized['financial_support'] = false;
        }

        return $normalized;
    }

    protected function normalizeGender(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $gender = strtolower((string) $value);

        return $gender ?: null;
    }

    protected function normalizeStatus(mixed $value): string
    {
        if ($value === null || $value === '') {
            return 'active';
        }

        $status = strtolower((string) $value);

        return $status ?: 'active';
    }

    protected function normalizeDate(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->format('Y-m-d');
        } catch (\Throwable $throwable) {
            return $value;
        }
    }

    /**
     * @return array{0:bool|null|mixed,1:bool}
     */
    protected function normalizeBoolean(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [false, true];
        }

        if (is_bool($value)) {
            return [$value, true];
        }

        if (is_numeric($value)) {
            $intValue = (int) $value;
            if (in_array($intValue, [0, 1], true)) {
                return [$intValue === 1, true];
            }

            return [$value, false];
        }

        if (is_string($value)) {
            $stringValue = strtolower(trim($value));

            if ($stringValue === '1' || $stringValue === 'true') {
                return [true, true];
            }
            if ($stringValue === '0' || $stringValue === 'false') {
                return [false, true];
            }

            return [$value, false];
        }

        return [$value, false];
    }

    protected function recordFailure(int $rowNumber, array $errorFields, array $messages, array $data): void
    {
        $columnsData = Arr::only($data, self::COLUMNS);

        $this->detailedFailures[] = [
            'row_number' => $rowNumber,
            'error_fields' => array_values(array_unique($errorFields)),
            'error_messages' => $messages,
            'data' => $columnsData,
        ];

        $this->onFailure(new Failure(
            $rowNumber,
            array_values(array_unique($errorFields)),
            $messages,
            $columnsData
        ));
    }
}
