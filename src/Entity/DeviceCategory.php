<?php

namespace Liopoos\AppleDeviceMapper\Entity;

/**
 * Device Category Constants and Utilities
 * 
 * Defines all Apple device categories and provides utilities for category identification.
 */
class DeviceCategory
{
    // Device Categories
    const IPHONE = 'iPhone';
    const IPAD = 'iPad';
    const IPOD = 'iPod';
    const WATCH = 'Watch';
    const APPLE_TV = 'AppleTV';
    const MAC = 'Mac';
    const HOMEPOD = 'HomePod';
    const VISION_PRO = 'VisionPro';
    const IBRIDGE = 'iBridge';
    const OTHER = 'Other';

    /**
     * Mapping from model identifier prefixes to categories
     *
     * @var array<string, string>
     */
    private static $prefixToCategoryMap = [
        'iphone' => self::IPHONE,
        'ipad' => self::IPAD,
        'ipod' => self::IPOD,
        'watch' => self::WATCH,
        'appletv' => self::APPLE_TV,
        'macbook' => self::MAC,
        'macmini' => self::MAC,
        'imac' => self::MAC,
        'macpro' => self::MAC,
        'mac' => self::MAC,
        'audioaccessory' => self::HOMEPOD,
        'realitydevice' => self::VISION_PRO,
        'ibridge' => self::IBRIDGE,
        'virtualmac' => self::MAC,
        'adp' => self::OTHER,
    ];

    /**
     * Get all available categories
     *
     * @return array<string>
     */
    public static function getAllCategories(): array
    {
        return [
            self::IPHONE,
            self::IPAD,
            self::IPOD,
            self::WATCH,
            self::APPLE_TV,
            self::MAC,
            self::HOMEPOD,
            self::VISION_PRO,
            self::IBRIDGE,
            self::OTHER,
        ];
    }

    /**
     * Get category from model identifier
     *
     * @param string $model Model identifier (e.g., "iphone10,1", "ipad11,1")
     * @return string Category name
     */
    public static function getCategoryFromModel(string $model): string
    {
        $lowerModel = strtolower($model);
        
        foreach (self::$prefixToCategoryMap as $prefix => $category) {
            if (strpos($lowerModel, $prefix) === 0) {
                return $category;
            }
        }
        
        return self::OTHER;
    }

    /**
     * Get data class name for a category
     *
     * @param string $category Category name
     * @return string Data class name
     */
    public static function getDataClassName(string $category): string
    {
        return $category . 'Data';
    }

    /**
     * Get data class full namespace
     *
     * @param string $category Category name
     * @return string Full class namespace
     */
    public static function getDataClassNamespace(string $category): string
    {
        return 'Liopoos\\AppleDeviceMapper\\Data\\' . self::getDataClassName($category);
    }
}
