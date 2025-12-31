<?php

namespace Liopoos\AppleDeviceMapper\Tests;

use InvalidArgumentException;
use Liopoos\AppleDeviceMapper\AppleDeviceMapper;
use PHPUnit\Framework\TestCase;

class AppleDeviceMapperTest extends TestCase
{
    /**
     * @var AppleDeviceMapper
     */
    private $mapper;

    protected function setUp(): void
    {
        $this->mapper = new AppleDeviceMapper();
    }

    public function testGetDeviceByModelReturnsCorrectDevice()
    {
        // Test with lowercase model identifiers (new format)
        $device = $this->mapper->getDeviceByModel('iPhone10,1');
        $this->assertInstanceOf('Liopoos\AppleDeviceMapper\Entity\AppleDevice', $device);
        $this->assertEquals('iphone10,1', $device->getModel());
        $this->assertEquals('iPhone 8 (Global)', $device->getName());
        $this->assertEquals('iPhone', $device->getCategory());

        // Test with uppercase also works (normalized internally)
        $device2 = $this->mapper->getDeviceByModel('iPhone10,1');
        $this->assertEquals('iphone10,1', $device2->getModel());
        $this->assertEquals('iPhone 8 (Global)', $device2->getName());
    }

    public function testGetDeviceByModelThrowsExceptionForInvalidModel()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Model identifier 'invalidmodel' not found");
        $this->mapper->getDeviceByModel('InvalidModel');
    }

    public function testGetDevicesByNameReturnsCollection()
    {
        // Test with a device that has multiple models
        $devices = $this->mapper->getDevicesByName('iPhone 8 (Global)');
        $this->assertInstanceOf('Tightenco\\Collect\\Support\\Collection', $devices);
        $this->assertGreaterThan(0, $devices->count());

        $firstDevice = $devices->first();
        $this->assertInstanceOf('Liopoos\\AppleDeviceMapper\\Entity\\AppleDevice', $firstDevice);
        $this->assertEquals('iphone10,1', $firstDevice->getModel());
        $this->assertEquals('iPhone 8 (Global)', $firstDevice->getName());
    }

    public function testGetDevicesByNameReturnsSingleDevice()
    {
        $devices = $this->mapper->getDevicesByName('iPhone 2G');
        $this->assertInstanceOf('Tightenco\\Collect\\Support\\Collection', $devices);
        $this->assertCount(1, $devices);
        $this->assertEquals('iphone1,1', $devices->first()->getModel());
    }

    public function testGetDevicesByNameThrowsExceptionForInvalidName()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Device name 'Invalid Device' not found");
        $this->mapper->getDevicesByName('Invalid Device');
    }

    public function testGetFirstDeviceByNameReturnsFirstDevice()
    {
        $device = $this->mapper->getFirstDeviceByName('iPhone 8 (Global)');
        $this->assertInstanceOf('Liopoos\\AppleDeviceMapper\\Entity\\AppleDevice', $device);
        $this->assertEquals('iphone10,1', $device->getModel());
        $this->assertEquals('iPhone 8 (Global)', $device->getName());
    }

    public function testGetFirstDeviceByNameWithSingleDevice()
    {
        $device = $this->mapper->getFirstDeviceByName('iPhone 2G');
        $this->assertInstanceOf('Liopoos\\AppleDeviceMapper\\Entity\\AppleDevice', $device);
        $this->assertEquals('iphone1,1', $device->getModel());
    }

    public function testGetFirstDeviceByNameThrowsExceptionForInvalidName()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->mapper->getFirstDeviceByName('Invalid Device');
    }

    public function testGetAllDevicesReturnsCollection()
    {
        $devices = $this->mapper->getAllDevices();
        $this->assertInstanceOf('Tightenco\\Collect\\Support\\Collection', $devices);
        $this->assertNotEmpty($devices);
        $this->assertGreaterThan(200, $devices->count());

        $firstDevice = $devices->first();
        $this->assertInstanceOf('Liopoos\\AppleDeviceMapper\\Entity\\AppleDevice', $firstDevice);
    }

    public function testGetAllDevicesContainsKnownEntries()
    {
        $devices = $this->mapper->getAllDevices();

        // Find iPhone 8 (Global)
        $iphone8 = $devices->first(function ($device) {
            return $device->getModel() === 'iphone10,1';
        });
        $this->assertNotNull($iphone8);
        $this->assertEquals('iPhone 8 (Global)', $iphone8->getName());

        // Find iPhone 2G
        $iphone2g = $devices->first(function ($device) {
            return $device->getModel() === 'iphone1,1';
        });
        $this->assertNotNull($iphone2g);
        $this->assertEquals('iPhone 2G', $iphone2g->getName());
    }

    public function testHasModelReturnsTrueForExistingModel()
    {
        $this->assertTrue($this->mapper->hasModel('iphone10,1'));
        $this->assertTrue($this->mapper->hasModel('iphone1,1'));
        // Test uppercase normalization
        $this->assertTrue($this->mapper->hasModel('iPhone10,1'));
    }

    public function testHasModelReturnsFalseForNonExistingModel()
    {
        $this->assertFalse($this->mapper->hasModel('InvalidModel'));
        $this->assertFalse($this->mapper->hasModel('iPhone99,99'));
        $this->assertFalse($this->mapper->hasModel(''));
    }

    public function testHasDeviceNameReturnsTrueForExistingName()
    {
        $this->assertTrue($this->mapper->hasDeviceName('iPhone 8 (Global)'));
        $this->assertTrue($this->mapper->hasDeviceName('iPhone 2G'));
        $this->assertTrue($this->mapper->hasDeviceName('iPad 1'));
    }

    public function testHasDeviceNameReturnsFalseForNonExistingName()
    {
        $this->assertFalse($this->mapper->hasDeviceName('Invalid Device'));
        $this->assertFalse($this->mapper->hasDeviceName('iPhone 99'));
        $this->assertFalse($this->mapper->hasDeviceName(''));
    }

    public function testGetAllDeviceNamesReturnsArray()
    {
        $deviceNames = $this->mapper->getAllDeviceNames();
        $this->assertIsArray($deviceNames);
        $this->assertNotEmpty($deviceNames);
        $this->assertContains('iPhone 8 (Global)', $deviceNames);
        $this->assertContains('iPad 1', $deviceNames);
    }

    public function testGetAllModelsReturnsArray()
    {
        $models = $this->mapper->getAllModels();
        $this->assertIsArray($models);
        $this->assertNotEmpty($models);
        $this->assertContains('iphone10,1', $models);
        $this->assertContains('ipad1,1', $models);
    }

    public function testGetStatisticsReturnsValidData()
    {
        $stats = $this->mapper->getStatistics();
        $this->assertIsArray($stats);
        $this->assertArrayHasKey('total_models', $stats);
        $this->assertArrayHasKey('total_device_names', $stats);
        $this->assertArrayHasKey('average_models_per_device', $stats);

        $this->assertGreaterThan(200, $stats['total_models']);
        $this->assertGreaterThan(0, $stats['total_device_names']);
        $this->assertGreaterThanOrEqual(1, $stats['average_models_per_device']);
    }

    public function testMultipleModelsForSameDevice()
    {
        // Test devices known to have multiple model identifiers
        $iphone8Devices = $this->mapper->getDevicesByName('iPhone 8 (Global)');
        $this->assertGreaterThan(0, $iphone8Devices->count());

        // Verify all devices have the same name
        $iphone8Devices->each(function ($device) {
            $this->assertEquals('iPhone 8 (Global)', $device->getName());
            $this->assertEquals('iPhone', $device->getCategory());
        });
    }

    public function testAppleWatchDevices()
    {
        // Test that Apple Watch devices are included
        $this->assertTrue($this->mapper->hasModel('watch1,1'));
        $device = $this->mapper->getDeviceByModel('watch1,1');
        $this->assertEquals('Apple Watch (38mm)', $device->getName());
        $this->assertEquals('Watch', $device->getCategory());
    }

    public function testiPadDevices()
    {
        // Test that iPad devices are included
        $this->assertTrue($this->mapper->hasModel('ipad1,1'));
        $device = $this->mapper->getDeviceByModel('ipad1,1');
        $this->assertEquals('iPad 1', $device->getName());
        $this->assertEquals('iPad', $device->getCategory());
    }

    public function testiPodDevices()
    {
        // Test that iPod devices are included
        $this->assertTrue($this->mapper->hasModel('ipod1,1'));
        $device = $this->mapper->getDeviceByModel('ipod1,1');
        $this->assertEquals('iPod touch 1G', $device->getName());
        $this->assertEquals('iPod', $device->getCategory());
    }

    public function testCaseInsensitivitySupported()
    {
        // The mapper now normalizes to lowercase
        $this->assertTrue($this->mapper->hasModel('iPhone10,1'));
        $this->assertTrue($this->mapper->hasModel('iphone10,1'));
        $this->assertTrue($this->mapper->hasModel('IPHONE10,1'));

        // All should return the same device
        $device1 = $this->mapper->getDeviceByModel('iPhone10,1');
        $device2 = $this->mapper->getDeviceByModel('iphone10,1');

        $this->assertEquals($device1->getName(), $device2->getName());
        $this->assertEquals($device1->getModel(), $device2->getModel());
    }

    public function testEmptyStringHandling()
    {
        $this->assertFalse($this->mapper->hasModel(''));
        $this->assertFalse($this->mapper->hasDeviceName(''));

        $this->expectException(InvalidArgumentException::class);
        $this->mapper->getDeviceByModel('');
    }

    public function testWhitespaceHandling()
    {
        // Test that whitespace is not trimmed
        $this->assertTrue($this->mapper->hasModel('iphone10,1'));
        $this->assertFalse($this->mapper->hasModel(' iphone10,1 '));
        $this->assertFalse($this->mapper->hasModel('iphone10,1 '));
        $this->assertFalse($this->mapper->hasModel(' iphone10,1'));
    }
}
