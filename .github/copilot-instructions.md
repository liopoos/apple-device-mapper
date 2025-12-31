# Apple Device Mapper - AI Agent Instructions

## Project Overview

This is a PHP library for bidirectional mapping between Apple device model identifiers (e.g., `iphone10,1`) and human-readable names (e.g., `iPhone 8 (Global)`). The project uses a **lazy-loading architecture with category-based data splitting** for optimal performance.

## Architecture (The "Why")

### Data Generation Pattern
- Source: `resources/devices.json` (from IPSW.me API)
- Build: `php build.php` auto-generates 10 category-specific data files in `src/Data/`
- **Critical**: Model identifiers are normalized to lowercase during build (`iPhone10,1` → `iphone10,1`)
- Categories: iPhone, iPad, Mac, Watch, AppleTV, iPod, HomePod, VisionPro, iBridge, Other

### Lazy Loading Strategy
- `DataLoader` implements Iterator pattern with static caching
- Each category data file (e.g., `iPhoneData.php`) loads only when accessed
- `DeviceCategory` maps model prefixes to categories: `iphone*` → iPhone, `ipad*` → iPad, `macbook*`/`imac*`/`mac*` → Mac, etc.

### Entity-First API (Version 2.0)
- Returns `AppleDevice` entities (model, name, category) NOT strings
- Uses `tightenco/collect` for Collection return types
- No backward-compatible string/array methods - pure entity/collection API

## Critical Workflows

### Adding/Updating Device Data
1. Update `resources/devices.json` with new entries
2. Run `php build.php` (auto-runs on `composer install/update`)
3. Generates category-specific files like `src/Data/iPhoneData.php`
4. **Do not manually edit** generated `*Data.php` files - they're overwritten

### Testing
```bash
vendor/bin/phpunit              # Run all tests
vendor/bin/phpunit --testdox    # Human-readable output
```

### Common Test Patterns
- Model lookups are case-insensitive but normalized: `getDeviceByModel('iPhone10,1')` returns model as `'iphone10,1'`
- Use `assertInstanceOf('Tightenco\\Collect\\Support\\Collection', $result)` for collection assertions
- All exceptions are `InvalidArgumentException` with descriptive messages

## Project-Specific Conventions

### Model Identifier Normalization
```php
// Input: Mixed case accepted
$device = $mapper->getDeviceByModel('iPhone10,1');  // ✓
$device = $mapper->getDeviceByModel('IPHONE10,1');  // ✓

// Output: Always lowercase
echo $device->getModel();  // "iphone10,1"
```

### Category Detection Logic
Located in `DeviceCategory::getCategoryFromModel()`:
- Uses **prefix matching** on lowercase identifiers
- Order matters: `macbook` checked before `mac` to avoid misclassification
- Falls back to `OTHER` category for unknown prefixes

### Collection Usage
```php
// Always returns Collection<AppleDevice>, never plain arrays
$devices = $mapper->getDevicesByCategory(DeviceCategory::IPHONE);

// Use Collection methods for filtering/mapping
$proDevices = $devices->filter(fn($d) => str_contains($d->getName(), 'Pro'));
```

## Key Files & Patterns

### Data Flow
1. `build.php` → reads JSON → calls `DeviceCategory::getCategoryFromModel()` → generates `src/Data/{Category}Data.php`
2. `AppleDeviceMapper` → calls `DataLoader::findDeviceNameByModel()` → lazy-loads category data → returns `AppleDevice`

### Entity Structure
`AppleDevice` has exactly 3 properties: `model`, `name`, `category`
- Includes `toArray()` and `__toString()` (returns name) methods
- Immutable - no setters

### Testing Conventions
- Setup: `$this->mapper = new AppleDeviceMapper()` in `setUp()`
- Model identifiers in tests use **actual data**: `'iphone10,1'` (exists), `'invalidmodel'` (doesn't exist)
- Device names must match exactly: `'iPhone 8 (Global)'` not `'iPhone 8'`

## Common Pitfalls

1. **Don't call old 1.x methods**: `getDeviceNameByModel()`, `getModelsByDeviceName()`, `getAllMappings()` were removed in 2.0
2. **Category data files are generated**: Never edit `src/Data/iPhoneData.php` etc. directly
3. **Prefix order in DeviceCategory**: Add more specific prefixes (like `macbookpro`) before generic ones (`mac`)
4. **Case sensitivity**: Input is case-insensitive, but all stored/returned models are lowercase

## Integration Points

- **External dependency**: Uses `tightenco/collect` ^8.0|^9.0 for Laravel-style Collections
- **Composer hooks**: `post-install-cmd` and `post-update-cmd` trigger `build.php`
- **PHP compatibility**: Requires PHP >=7.3 (type hints, no constructor property promotion)

## Development Commands

```bash
composer install          # Install deps + auto-generate data files
php build.php            # Manually regenerate data files
vendor/bin/phpunit       # Run test suite (24 tests, 84 assertions)
```
