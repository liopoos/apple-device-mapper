<?php

namespace Liopoos\AppleDeviceMapper\Entity;

/**
 * Apple Device Entity
 * 
 * Represents an Apple device with its model identifier, name, and category.
 */
class AppleDevice
{
    /**
     * @var string Device model identifier (e.g., "iphone10,1")
     */
    private $model;

    /**
     * @var string Device name (e.g., "iPhone 8 (Global)")
     */
    private $name;

    /**
     * @var string Device category (e.g., "iPhone", "iPad", "Mac")
     */
    private $category;

    /**
     * Constructor
     *
     * @param string $model Device model identifier
     * @param string $name Device name
     * @param string $category Device category
     */
    public function __construct(string $model, string $name, string $category)
    {
        $this->model = $model;
        $this->name = $name;
        $this->category = $category;
    }

    /**
     * Get device model identifier
     *
     * @return string
     */
    public function getModel(): string
    {
        return $this->model;
    }

    /**
     * Get device name
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Get device category
     *
     * @return string
     */
    public function getCategory(): string
    {
        return $this->category;
    }

    /**
     * Convert to array
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'model' => $this->model,
            'name' => $this->name,
            'category' => $this->category,
        ];
    }

    /**
     * Convert to string (returns device name)
     *
     * @return string
     */
    public function __toString(): string
    {
        return $this->name;
    }
}
