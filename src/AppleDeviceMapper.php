<?php

namespace Liopoos\AppleDeviceMapper;

use InvalidArgumentException;
use Liopoos\AppleDeviceMapper\Data\DataLoader;
use Liopoos\AppleDeviceMapper\Entity\AppleDevice;
use Liopoos\AppleDeviceMapper\Entity\DeviceCategory;
use Tightenco\Collect\Support\Collection;

/**
 * Apple Device Mapper
 *
 * Provides bidirectional mapping between Apple device model identifiers
 * and device names. Now uses lazy-loaded data by category and returns
 * AppleDevice entities and Collections.
 */
class AppleDeviceMapper
{
    /**
     * Get device by model identifier
     *
     * @param string $model The model identifier (e.g., "iphone10,1")
     * @return AppleDevice The device entity
     * @throws InvalidArgumentException If the model identifier is not found
     */
    public function getDeviceByModel(string $model): AppleDevice
    {
        $model = strtolower($model); // Normalize to lowercase
        $deviceName = DataLoader::findDeviceNameByModel($model);

        if ($deviceName === null) {
            throw new InvalidArgumentException(
                "Model identifier '{$model}' not found in device mapping"
            );
        }

        $category = DeviceCategory::getCategoryFromModel($model);
        return new AppleDevice($model, $deviceName, $category);
    }

    /**
     * Get all devices by device name
     *
     * Note: Some device names correspond to multiple model identifiers
     * (e.g., different variants for different regions/carriers)
     *
     * @param string $deviceName The device name (e.g., "iPhone 8 (Global)")
     * @return Collection<AppleDevice> Collection of device entities
     * @throws InvalidArgumentException If the device name is not found
     */
    public function getDevicesByName(string $deviceName): Collection
    {
        $models = DataLoader::findModelsByDeviceName($deviceName);

        if (empty($models)) {
            throw new InvalidArgumentException(
                "Device name '{$deviceName}' not found in device mapping"
            );
        }

        $devices = array_map(function ($model) use ($deviceName) {
            $category = DeviceCategory::getCategoryFromModel($model);
            return new AppleDevice($model, $deviceName, $category);
        }, $models);

        return collect($devices);
    }

    /**
     * Get the first device by device name
     *
     * When multiple model identifiers exist for a device name,
     * this method returns the first one
     *
     * @param string $deviceName The device name
     * @return AppleDevice The first device entity
     * @throws InvalidArgumentException If the device name is not found
     */
    public function getFirstDeviceByName(string $deviceName): AppleDevice
    {
        return $this->getDevicesByName($deviceName)->first();
    }

    /**
     * Get all devices as a Collection
     *
     * @return Collection<AppleDevice> Collection of all device entities
     */
    public function getAllDevices(): Collection
    {
        $mappings = DataLoader::getAllModelToNameMap();
        $devices = [];

        foreach ($mappings as $model => $name) {
            $category = DeviceCategory::getCategoryFromModel($model);
            $devices[] = new AppleDevice($model, $name, $category);
        }

        return collect($devices);
    }

    /**
     * Get devices by category
     *
     * @param string $category Category name (e.g., "iPhone", "iPad")
     * @return Collection<AppleDevice> Collection of device entities
     */
    public function getDevicesByCategory(string $category): Collection
    {
        $mappings = DataLoader::getModelToNameMap($category);
        $devices = [];

        foreach ($mappings as $model => $name) {
            $devices[] = new AppleDevice($model, $name, $category);
        }

        return collect($devices);
    }

    /**
     * Check if a model identifier exists
     *
     * @param string $model The model identifier to check
     * @return bool True if the model exists, false otherwise
     */
    public function hasModel(string $model): bool
    {
        $model = strtolower($model);
        return DataLoader::findDeviceNameByModel($model) !== null;
    }

    /**
     * Check if a device name exists
     *
     * @param string $deviceName The device name to check
     * @return bool True if the device name exists, false otherwise
     */
    public function hasDeviceName(string $deviceName): bool
    {
        $models = DataLoader::findModelsByDeviceName($deviceName);
        return !empty($models);
    }

    /**
     * Get all unique device names
     *
     * @return array<string> Array of all device names
     */
    public function getAllDeviceNames(): array
    {
        $nameToModels = DataLoader::getAllNameToModelsMap();
        return array_keys($nameToModels);
    }

    /**
     * Get all model identifiers
     *
     * @return array<string> Array of all model identifiers
     */
    public function getAllModels(): array
    {
        $modelToName = DataLoader::getAllModelToNameMap();
        return array_keys($modelToName);
    }

    /**
     * Get statistics about the device mapping
     *
     * @return array<string, int|float> Statistics including total models and device names
     */
    public function getStatistics(): array
    {
        $modelToName = DataLoader::getAllModelToNameMap();
        $nameToModels = DataLoader::getAllNameToModelsMap();

        return [
            'total_models' => count($modelToName),
            'total_device_names' => count($nameToModels),
            'average_models_per_device' => count($modelToName) / max(count($nameToModels), 1),
        ];
    }
}
