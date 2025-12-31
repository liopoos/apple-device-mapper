<?php

namespace Liopoos\AppleDeviceMapper\Data;

use Liopoos\AppleDeviceMapper\Entity\DeviceCategory;
use Iterator;

/**
 * Data Loader with Iterator Pattern
 *
 * Provides lazy loading of device data by category to optimize memory usage.
 * Only loads category data when it's actually needed.
 */
class DataLoader implements Iterator
{
    /**
     * Cache for loaded category data classes
     *
     * @var array<string, array>
     */
    private static $loadedCategories = [];

    /**
     * Current categories for iteration
     *
     * @var array<string>
     */
    private $categories;

    /**
     * Current position in iteration
     *
     * @var int
     */
    private $position = 0;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->categories = DeviceCategory::getAllCategories();
        $this->position = 0;
    }

    /**
     * Load data for a specific category (lazy loading)
     *
     * @param string $category Category name
     * @return array{modelToName: array<string, string>, nameToModels: array<string, array<string>>}
     */
    public static function loadCategory(string $category): array
    {
        // Return from cache if already loaded
        if (isset(self::$loadedCategories[$category])) {
            return self::$loadedCategories[$category];
        }

        $className = DeviceCategory::getDataClassNamespace($category);

        // Check if class exists
        if (!class_exists($className)) {
            // Return empty data if category data class doesn't exist
            return [
                'modelToName' => [],
                'nameToModels' => [],
            ];
        }

        // Load data from the category class
        $data = [
            'modelToName' => $className::getModelToNameMap(),
            'nameToModels' => $className::getNameToModelsMap(),
        ];

        // Cache the loaded data
        self::$loadedCategories[$category] = $data;

        return $data;
    }

    /**
     * Get model to name map for a specific category
     *
     * @param string $category Category name
     * @return array<string, string>
     */
    public static function getModelToNameMap(string $category): array
    {
        $data = self::loadCategory($category);
        return $data['modelToName'];
    }

    /**
     * Get name to models map for a specific category
     *
     * @param string $category Category name
     * @return array<string, array<string>>
     */
    public static function getNameToModelsMap(string $category): array
    {
        $data = self::loadCategory($category);
        return $data['nameToModels'];
    }

    /**
     * Get all model to name mappings across all categories
     *
     * @return array<string, string>
     */
    public static function getAllModelToNameMap(): array
    {
        $result = [];
        $categories = DeviceCategory::getAllCategories();

        foreach ($categories as $category) {
            $data = self::loadCategory($category);
            $result = array_merge($result, $data['modelToName']);
        }

        return $result;
    }

    /**
     * Get all name to models mappings across all categories
     *
     * @return array<string, array<string>>
     */
    public static function getAllNameToModelsMap(): array
    {
        $result = [];
        $categories = DeviceCategory::getAllCategories();

        foreach ($categories as $category) {
            $data = self::loadCategory($category);

            foreach ($data['nameToModels'] as $name => $models) {
                if (!isset($result[$name])) {
                    $result[$name] = [];
                }
                $result[$name] = array_merge($result[$name], $models);
            }
        }

        return $result;
    }

    /**
     * Find device name by model identifier
     *
     * @param string $model Model identifier (will be normalized to lowercase)
     * @return string|null Device name or null if not found
     */
    public static function findDeviceNameByModel(string $model): ?string
    {
        $model = strtolower($model);
        $category = DeviceCategory::getCategoryFromModel($model);

        $data = self::loadCategory($category);
        return $data['modelToName'][$model] ?? null;
    }

    /**
     * Find models by device name
     *
     * @param string $deviceName Device name
     * @return array<string> Array of model identifiers
     */
    public static function findModelsByDeviceName(string $deviceName): array
    {
        // We need to search across all categories since we don't know which category
        $categories = DeviceCategory::getAllCategories();

        foreach ($categories as $category) {
            $data = self::loadCategory($category);

            if (isset($data['nameToModels'][$deviceName])) {
                return $data['nameToModels'][$deviceName];
            }
        }

        return [];
    }

    /**
     * Clear the cache (useful for testing)
     *
     * @return void
     */
    public static function clearCache(): void
    {
        self::$loadedCategories = [];
    }

    // Iterator interface implementation

    /**
     * Rewind the iterator to the first element
     *
     * @return void
     */
    public function rewind(): void
    {
        $this->position = 0;
    }

    /**
     * Return the current element
     *
     * @return array{category: string, data: array}
     */
    public function current(): array
    {
        $category = $this->categories[$this->position];
        return [
            'category' => $category,
            'data' => self::loadCategory($category),
        ];
    }

    /**
     * Return the key of the current element
     *
     * @return int
     */
    public function key(): int
    {
        return $this->position;
    }

    /**
     * Move forward to next element
     *
     * @return void
     */
    public function next(): void
    {
        ++$this->position;
    }

    /**
     * Check if current position is valid
     *
     * @return bool
     */
    public function valid(): bool
    {
        return isset($this->categories[$this->position]);
    }
}
