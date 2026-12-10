<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\BookingRepository;
use App\Repositories\MachineRepository;
use Exception;
use Throwable;

class MachineService
{
    private const ADMIN_STATUSES = ['Available', 'In use', 'Out of service'];

    private MachineRepository $machines;

    public function __construct()
    {
        $this->machines = new MachineRepository();
    }

    public function add(array $input, ?array $file): array
    {
        $machineName = trim((string) ($input['machine_name'] ?? ''));
        $serial = trim((string) ($input['serial_number'] ?? ''));

        if ($machineName === '' || $serial === '') {
            return ['success' => false, 'error' => 'Machine name and serial number are required'];
        }
        if ($this->machines->machineNameExists($machineName)) {
            return ['success' => false, 'error' => 'Machine name already exists'];
        }
        if ($this->machines->serialTypeExists($serial)) {
            return ['success' => false, 'error' => 'Serial number already exists'];
        }
        if ($error = $this->validateNumbers($input)) {
            return ['success' => false, 'error' => $error];
        }

        try {
            $imagePath = $this->uploadImage($file, true);
            $this->machines->addMachine(
                $serial,
                (string) ($input['capacity'] ?? ''),
                (string) ($input['price_per_use'] ?? ''),
                (string) ($input['washing_time'] ?? ''),
                $machineName,
                (string) $imagePath
            );
            return ['success' => true];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function edit(array $input, ?array $file): array
    {
        $oldName = (string) ($input['old_machine_name'] ?? '');
        $newName = trim((string) ($input['machine_name'] ?? ''));
        $serial = trim((string) ($input['serial_number'] ?? ''));

        if ($oldName === '' || $newName === '' || $serial === '') {
            return ['success' => false, 'error' => 'Machine name and serial number are required'];
        }
        if ($this->machines->machineNameExists($newName, $oldName)) {
            return ['success' => false, 'error' => 'Machine name already exists'];
        }
        if ($this->machines->serialUsedByOther($serial, $oldName)) {
            return ['success' => false, 'error' => 'Serial number already exists'];
        }
        if ($error = $this->validateNumbers($input)) {
            return ['success' => false, 'error' => $error];
        }
        if ($newName !== $oldName && (new BookingRepository())->hasActiveForMachine($oldName)) {
            return ['success' => false, 'error' => 'This machine is in use. Rename it after the current booking ends.'];
        }

        try {
            $imagePath = $this->uploadImage($file, false);
            $this->machines->updateMachine(
                $oldName,
                $newName,
                $serial,
                (string) ($input['capacity'] ?? ''),
                (string) ($input['price_per_use'] ?? ''),
                (string) ($input['washing_time'] ?? ''),
                $imagePath
            );
            return ['success' => true];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function delete(string $machineName): array
    {
        if ($machineName === '') {
            return ['success' => false, 'error' => 'Machine name is required'];
        }
        if ((new BookingRepository())->hasActiveForMachine($machineName)) {
            return ['success' => false, 'error' => 'This machine has an active booking. Try again when it is free.'];
        }
        $this->machines->softDelete($machineName);
        return ['success' => true, 'message' => 'Machine removed from service'];
    }

    public function toggle(string $machineName, ?string $newStatus): array
    {
        if ($machineName === '') {
            return ['success' => false, 'error' => 'Machine name is required'];
        }
        if ($newStatus === null || $newStatus === '') {
            $current = $this->machines->status($machineName);
            $newStatus = $current === 'Available' ? 'In use' : 'Available';
        }
        if (!in_array($newStatus, self::ADMIN_STATUSES, true)) {
            return ['success' => false, 'error' => 'Invalid status'];
        }
        if ((new BookingRepository())->hasActiveForMachine($machineName)) {
            return ['success' => false, 'error' => 'A customer is using this machine. Change the status after the booking ends.'];
        }
        $this->machines->setStatus($machineName, $newStatus);
        return ['success' => true];
    }

    private function validateNumbers(array $input): ?string
    {
        $capacity = $input['capacity'] ?? '';
        $price = $input['price_per_use'] ?? '';
        $minutes = $input['washing_time'] ?? '';

        if (!is_numeric($capacity) || (float) $capacity <= 0 || (float) $capacity > 999) {
            return 'Capacity must be a number between 0.1 and 999 kg';
        }
        if (!is_numeric($price) || (float) $price < 0 || (float) $price > 999999) {
            return 'Price must be a positive number';
        }
        if (!ctype_digit((string) $minutes) || (int) $minutes < 1 || (int) $minutes > 600) {
            return 'Washing time must be a whole number of minutes (1-600)';
        }
        return null;
    }

    private function uploadImage(?array $file, bool $required): ?string
    {
        $hasUpload = $file
            && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
            && ($file['size'] ?? 0) > 0;

        if (!$hasUpload) {
            if ($required) {
                throw new Exception('Failed to upload image');
            }
            return null;
        }

        $dir = public_path('assets/images/machines');
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new Exception('Failed to create upload directory');
        }

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp',
        ];
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']) ?: '';
        if (!isset($allowedTypes[$mime])) {
            throw new Exception('Invalid image type. Please upload JPG, PNG or GIF.');
        }

        $fileName = time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowedTypes[$mime];
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $fileName)) {
            throw new Exception('Failed to upload image');
        }

        return 'assets/images/machines/' . $fileName;
    }
}
