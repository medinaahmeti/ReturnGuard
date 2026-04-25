# ReturnGuard

ReturnGuard is a Shopware 6.7 plugin for detecting products, customers, and categories with a high risk of returns or cancellations.

## What it does

ReturnGuard analyzes order history and calculates risk scores for:

- customers
- products
- categories

It stores:

- risk snapshots in `return_guard_risk_snapshot`
- customer flags in `return_guard_customer_flag`
- product flags in `return_guard_product_flag`
- category flags in `return_guard_category_flag`

It also provides a Shopware Administration module under **Marketing > ReturnGuard** with:

- Dashboard
- Customers
- Products
- Categories

---

## Main features

- order-history based scoring
- customer, product, and category risk detection
- configurable thresholds and weights
- scheduled scoring via Shopware scheduled tasks
- DAL entities for snapshots and flags
- Administration pages with repository-based listings
- dashboard API for overview and high-risk results
- snapshot cleanup and latest snapshot tracking

---

## Current architecture

### Core services
- `ReturnGuard\Config\ReturnGuardConfigService`
- `ReturnGuard\Service\OrderPatternAnalyzer`
- `ReturnGuard\Service\RiskScoringService`
- `ReturnGuard\Service\ReturnGuardScoringRunner`

### Shared services
- `ReturnGuard\Service\Shared\ReturnGuardSnapshotCleanupService`
- `ReturnGuard\Service\Shared\ReturnGuardDashboardReader`

### Customer domain
- `ReturnGuard\Service\Customer\CustomerScoringRunner`
- `ReturnGuard\Service\Customer\CustomerSnapshotWriter`
- `ReturnGuard\Service\Customer\CustomerFlagReader`

### Product domain
- `ReturnGuard\Service\Product\ProductScoringRunner`
- `ReturnGuard\Service\Product\ProductSnapshotWriter`
- `ReturnGuard\Service\Product\ProductFlagReader`

### Category domain
- `ReturnGuard\Service\Category\CategoryScoringRunner`
- `ReturnGuard\Service\Category\CategorySnapshotWriter`
- `ReturnGuard\Service\Category\CategoryFlagReader`

### Scheduled task
- `ReturnGuard\ScheduledTask\ReturnGuardScoringTask`
- `ReturnGuard\ScheduledTask\ReturnGuardScoringTaskHandler`

### Admin controller
- `ReturnGuard\Controller\Admin\ReturnGuardDashboardController`

---

## Database tables

### `return_guard_risk_snapshot`
Stores scored snapshots for customer, product, and category runs.

Important fields:
- `score`
- `risk_level`
- `snapshot_type`
- `is_latest`
- `signals`

### `return_guard_customer_flag`
Stores customer-level flags.

### `return_guard_product_flag`
Stores product-level flags.

### `return_guard_category_flag`
Stores category-level flags.

---

## DAL entities

Implemented:

- `RiskSnapshotDefinition`
- `RiskSnapshotEntity`
- `RiskSnapshotCollection`
- `CustomerFlagDefinition`
- `CustomerFlagEntity`
- `CustomerFlagCollection`
- `ProductFlagDefinition`
- `ProductFlagEntity`
- `ProductFlagCollection`
- `CategoryFlagDefinition`
- `CategoryFlagEntity`
- `CategoryFlagCollection`

Repositories used:

- `return_guard_risk_snapshot.repository`
- `return_guard_customer_flag.repository`
- `return_guard_product_flag.repository`
- `return_guard_category_flag.repository`

---

## Scoring flow

### Global flow
1. scheduled task starts scoring
2. old snapshots are cleaned up
3. customer scoring runs
4. product scoring runs
5. category scoring runs

### Customer flow
1. load customer order history
2. analyze customer behavior
3. calculate score
4. write snapshot
5. upsert flags

### Product flow
1. load product order history
2. calculate product signals
3. calculate score
4. write snapshot
5. upsert flags

### Category flow
1. load category order history
2. calculate category signals
3. calculate score
4. write snapshot
5. upsert flags

---

## Snapshot lifecycle

ReturnGuard keeps snapshot history and tracks the current snapshot with `is_latest`.

Behavior:
- previous latest snapshot for the same entity/type is set to `false`
- new snapshot is inserted with `is_latest = true`

This makes it easier to query current risk state while keeping history.

---

## Configuration

### General
- `enableScoring`
- `highRiskThreshold`
- `mediumRiskThreshold`
- `minimumOrdersForPatternAnalysis`
- `dashboardTopLimit`
- `customerReturnRateFlagThreshold`
- `customerCancelRateFlagThreshold`
- `productReturnRateFlagThreshold`
- `productCancelRateFlagThreshold`
- `categoryReturnRateFlagThreshold`
- `categoryCancelRateFlagThreshold`
- `multipleSizesFrequencyThreshold`
- `newCustomerOrderThreshold`
- `snapshotRetentionDays`

### Score weights
- `customerReturnRateWeight`
- `customerCancelRateWeight`
- `productReturnRateWeight`
- `productCancelRateWeight`
- `categoryReturnRateWeight`
- `categoryCancelRateWeight`
- `highDiscountOrderWeight`
- `multipleSizesSameOrderWeight`
- `newCustomerWeight`

### Important defaults
- `highRiskThreshold`: `70`
- `mediumRiskThreshold`: `40`
- `dashboardTopLimit`: `25`
- `snapshotRetentionDays`: `30`

---

## Dashboard behavior

Endpoint:
- `GET /api/_action/return-guard/dashboard`

The dashboard:
- loads overview data from the controller API
- uses `highRiskThreshold` from plugin config
- uses `dashboardTopLimit` from plugin config
- only shows high-risk customer/product/category rows in the dashboard tables

This keeps the KPI cards and dashboard tables aligned.

---

## Administration module

Location:
- **Marketing > ReturnGuard**

Pages:
- Dashboard
- Customers
- Products
- Categories

### Data loading strategy
- **Dashboard** uses the custom backend API endpoint
- **Customers / Products / Categories** use Shopware `repositoryFactory` directly

This follows the Shopware admin flow:
- custom API for aggregated overview data
- DAL repositories for entity-based listings

---

## Shopware commands

### Scheduled tasks
```bash
bin/console scheduled-task:register
bin/console scheduled-task:list
bin/console scheduled-task:run-single return_guard.scoring
bin/console scheduled-task:run
bin/console messenger:consume
```

### Plugin refresh
```bash
composer dump-autoload
bin/console plugin:refresh
bin/console cache:clear
bin/console messenger:consume
```

### Migrations
```bash
bin/console database:migrate ReturnGuard --all
Administration build
composer build:js:admin
bin/console messenger:consume
```