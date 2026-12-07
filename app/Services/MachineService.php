<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\MachineRepository;
use Exception;
use Throwable;

class MachineService
{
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
        $this->machines->softDelete($machineName);
        return ['success' => true, 'message' => 'Machine deleted successfully'];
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
        $this->machines->setStatus($machineName, $newStatus);
        return ['success' => true];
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
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new Exception('Failed to create upload directory');
        }

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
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
