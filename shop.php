<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$defaultCategories = array(
    array('name' => 'Home & Living', 'slug' => 'home-living'),
    array('name' => 'Clothing', 'slug' => 'clothing'),
    array('name' => 'Beauty & Wellness', 'slug' => 'beauty-wellness'),
    array('name' => 'Gifts', 'slug' => 'gifts'),
    array('name' => 'Kitchen & Dining', 'slug' => 'kitchen-dining'),
    array('name' => 'Books & Paper', 'slug' => 'books-paper'),
    array('name' => 'Plants & Garden', 'slug' => 'plants-garden'),
    array('name' => 'Accessories', 'slug' => 'accessories'),
);
$categories = $defaultCategories;
$products = array();
$categorySlug = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';
$query = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$sort = isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : 'newest';
$categoryFiltersSubmitted = isset($_GET['categories']) && is_array($_GET['categories']);
$requestedCategorySlugs = $categoryFiltersSubmitted ? $_GET['categories'] : array();
$requestedBrands = isset($_GET['brands']) && is_array($_GET['brands']) ? $_GET['brands'] : array();
$minPriceInput = isset($_GET['min_price']) && is_string($_GET['min_price']) ? trim($_GET['min_price']) : '';
$maxPriceInput = isset($_GET['max_price']) && is_string($_GET['max_price']) ? trim($_GET['max_price']) : '';
$discountFilter = isset($_GET['discount']) && is_string($_GET['discount']) ? $_GET['discount'] : '';
$ratingFilter = isset($_GET['rating']) && is_string($_GET['rating']) ? $_GET['rating'] : '';
$selectedCategory = null;
$selectedCategorySlugs = array();
$selectedBrands = array();
$availableBrands = array();
$priceBounds = array('minimum' => null, 'maximum' => null);
$catalogueReady = true;
$categoryExists = $categorySlug === '';
$filterError = '';
$totalProducts = 0;
$searchAction = 'shop.php';
$searchCategory = '';

try {
    $connection = db();
    $categoryStatement = $connection->query(
        'SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC LIMIT 20'
    );
    $categories = $categoryStatement->fetchAll();

    foreach ($categories as $category) {
        if ($category['slug'] === $categorySlug) {
            $selectedCategory = $category;
            $categoryExists = true;
            break;
        }
    }

    if ($categoryExists) {
        $categorySlugs = array();
        foreach ($categories as $category) {
            $categorySlugs[] = $category['slug'];
        }
        if ($categoryFiltersSubmitted) {
            foreach ($requestedCategorySlugs as $requestedSlug) {
                if (is_string($requestedSlug) && in_array($requestedSlug, $categorySlugs, true)) {
                    $selectedCategorySlugs[] = $requestedSlug;
                }
            }
        } elseif ($categorySlug !== '') {
            $selectedCategorySlugs[] = $categorySlug;
        }

        $baseConditions = array('p.status = :status', 'p.stock_quantity > 0', 'sp.status = :seller_status');
        $baseParameters = array(':status' => 'approved', ':seller_status' => 'approved');

        if (count($selectedCategorySlugs) > 0) {
            $categoryPlaceholders = array();
            foreach ($selectedCategorySlugs as $index => $slug) {
                $placeholder = ':category_' . $index;
                $categoryPlaceholders[] = $placeholder;
                $baseParameters[$placeholder] = $slug;
            }
            $baseConditions[] = 'c.slug IN (' . implode(', ', $categoryPlaceholders) . ')';
        }

        if ($query !== '') {
            $baseConditions[] = '(p.name LIKE :query_name OR p.description LIKE :query_description OR c.name LIKE :query_category OR sp.shop_name LIKE :query_shop)';
            $searchTerm = '%' . $query . '%';
            $baseParameters[':query_name'] = $searchTerm;
            $baseParameters[':query_description'] = $searchTerm;
            $baseParameters[':query_category'] = $searchTerm;
            $baseParameters[':query_shop'] = $searchTerm;
        }

        $baseWhere = implode(' AND ', $baseConditions);
        $facetFrom = ' FROM products p
                       INNER JOIN categories c ON c.id = p.category_id
                       INNER JOIN seller_profiles sp ON sp.user_id = p.seller_id';

        $brandStatement = $connection->prepare(
            'SELECT DISTINCT sp.shop_name' . $facetFrom . '
             WHERE ' . $baseWhere . '
             ORDER BY sp.shop_name ASC
             LIMIT 40'
        );
        $brandStatement->execute($baseParameters);
        $availableBrands = $brandStatement->fetchAll(PDO::FETCH_COLUMN);

        foreach ($requestedBrands as $requestedBrand) {
            if (is_string($requestedBrand) && in_array($requestedBrand, $availableBrands, true)) {
                $selectedBrands[] = $requestedBrand;
            }
        }

        $priceStatement = $connection->prepare(
            'SELECT MIN(p.price) AS minimum, MAX(p.price) AS maximum' . $facetFrom . '
             WHERE ' . $baseWhere
        );
        $priceStatement->execute($baseParameters);
        $priceBounds = $priceStatement->fetch() ?: $priceBounds;

        $conditions = $baseConditions;
        $parameters = $baseParameters;

        if (count($selectedBrands) > 0) {
            $brandPlaceholders = array();
            foreach ($selectedBrands as $index => $brand) {
                $placeholder = ':brand_' . $index;
                $brandPlaceholders[] = $placeholder;
                $parameters[$placeholder] = $brand;
            }
            $conditions[] = 'sp.shop_name IN (' . implode(', ', $brandPlaceholders) . ')';
        }

        $allowedDiscounts = array('10', '20', '30', '50');
        if ($discountFilter !== '' && !in_array($discountFilter, $allowedDiscounts, true)) {
            $filterError = 'Choose a valid discount filter.';
            $discountFilter = '';
        }
        if ($discountFilter !== '') {
            $conditions[] = 'p.compare_at_price > p.price
                             AND ((p.compare_at_price - p.price) / p.compare_at_price) >= :minimum_discount';
            $parameters[':minimum_discount'] = (int) $discountFilter / 100;
        }

        if ($ratingFilter !== '' && !in_array($ratingFilter, array('3', '4'), true)) {
            $filterError = 'Choose a valid customer rating filter.';
            $ratingFilter = '';
        }
        if ($ratingFilter !== '') {
            $conditions[] = 'COALESCE(product_ratings.average_rating, 0) >= :minimum_rating';
            $parameters[':minimum_rating'] = (int) $ratingFilter;
        }

        $priceInputPattern = '/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/D';
        $minPriceValid = $minPriceInput === '' || preg_match($priceInputPattern, $minPriceInput) === 1;
        $maxPriceValid = $maxPriceInput === '' || preg_match($priceInputPattern, $maxPriceInput) === 1;
        if (!$minPriceValid || !$maxPriceValid) {
            $filterError = 'Enter a valid price using up to two decimal places.';
        } elseif (
            $minPriceInput !== ''
            && $maxPriceInput !== ''
            && (float) $minPriceInput > (float) $maxPriceInput
        ) {
            $filterError = 'Minimum price cannot be greater than maximum price.';
        } else {
            if ($minPriceInput !== '') {
                $conditions[] = 'p.price >= :minimum_price';
                $parameters[':minimum_price'] = $minPriceInput;
            }
            if ($maxPriceInput !== '') {
                $conditions[] = 'p.price <= :maximum_price';
                $parameters[':maximum_price'] = $maxPriceInput;
            }
        }

        $orderBy = 'p.created_at DESC';
        if ($sort === 'price_low') {
            $orderBy = 'p.price ASC, p.id DESC';
        } elseif ($sort === 'price_high') {
            $orderBy = 'p.price DESC, p.id DESC';
        } elseif ($sort === 'popular') {
            $orderBy = 'p.sales_count DESC, p.created_at DESC';
        }

        $productFrom = $facetFrom . '
                       LEFT JOIN (
                           SELECT product_id, AVG(rating) AS average_rating, COUNT(*) AS review_count
                           FROM reviews
                           WHERE status = :review_status
                           GROUP BY product_id
                       ) product_ratings ON product_ratings.product_id = p.id';
        $parameters[':review_status'] = 'published';

        $countStatement = $connection->prepare(
            'SELECT COUNT(*)' . $productFrom . '
             WHERE ' . implode(' AND ', $conditions)
        );
        $countStatement->execute($parameters);
        $totalProducts = (int) $countStatement->fetchColumn();

        $productSql = 'SELECT p.id, p.name, p.price, p.compare_at_price, p.primary_image, p.sales_count,
                              c.name AS category_name, sp.shop_name,
                              COALESCE(product_ratings.average_rating, 0) AS average_rating,
                              COALESCE(product_ratings.review_count, 0) AS review_count' . $productFrom . '
                       WHERE ' . implode(' AND ', $conditions) . '
                       ORDER BY ' . $orderBy . '
                       LIMIT 32';
        $productStatement = $connection->prepare($productSql);
        $productStatement->execute($parameters);
        $products = $productStatement->fetchAll();
    }
} catch (PDOException $exception) {
    error_log('DRAZOE shop catalogue error: ' . $exception->getMessage());
    $catalogueReady = false;
}

if (count($categories) === 0) {
    $categories = $defaultCategories;
}

if ($categorySlug !== '' && $catalogueReady && !$categoryExists) {
    http_response_code(404);
}

$categoryName = $selectedCategory !== null ? $selectedCategory['name'] : 'All products';
if ($selectedCategory === null && count($selectedCategorySlugs) === 1) {
    foreach ($categories as $category) {
        if ($category['slug'] === $selectedCategorySlugs[0]) {
            $categoryName = $category['name'];
            break;
        }
    }
}
$searchCategory = count($selectedCategorySlugs) === 1 ? $selectedCategorySlugs[0] : '';
$activeFilterCount = count($selectedCategorySlugs) + count($selectedBrands);
if ($minPriceInput !== '') {
    $activeFilterCount++;
}
if ($maxPriceInput !== '') {
    $activeFilterCount++;
}
if ($discountFilter !== '') {
    $activeFilterCount++;
}
if ($ratingFilter !== '') {
    $activeFilterCount++;
}
$clearFiltersUrl = app_url('shop.php' . ($query !== '' ? '?q=' . rawurlencode($query) : ''));
$pageTitle = 'Shop ' . ($categoryName !== 'All products' ? $categoryName . ' | ' : '') . 'DRAZOE';

require __DIR__ . '/includes/header.php';
?>
<section class="shop-page collection-section">
    <div class="market-shell">
        <div class="shop-breadcrumb">
            <a href="<?= h(app_url('index.php')) ?>">Home</a>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            <span><?= h($categoryName) ?></span>
        </div>
        <div class="market-section-heading shop-heading">
            <div>
                <span class="section-kicker"><?= count($selectedCategorySlugs) > 0 ? 'SHOP BY CATEGORY' : 'DISCOVER SOMETHING NEW' ?></span>
                <h1><?= h($categoryName) ?></h1>
                <?php if ($query !== ''): ?><p class="search-caption">Search results for “<?= h($query) ?>”</p><?php endif; ?>
            </div>
            <form class="sort-form" action="<?= h(app_url('shop.php')) ?>" method="get">
                <?php if ($query !== ''): ?><input type="hidden" name="q" value="<?= h($query) ?>"><?php endif; ?>
                <?php foreach ($selectedCategorySlugs as $selectedSlug): ?><input type="hidden" name="categories[]" value="<?= h($selectedSlug) ?>"><?php endforeach; ?>
                <?php foreach ($selectedBrands as $selectedBrand): ?><input type="hidden" name="brands[]" value="<?= h($selectedBrand) ?>"><?php endforeach; ?>
                <?php if ($minPriceInput !== ''): ?><input type="hidden" name="min_price" value="<?= h($minPriceInput) ?>"><?php endif; ?>
                <?php if ($maxPriceInput !== ''): ?><input type="hidden" name="max_price" value="<?= h($maxPriceInput) ?>"><?php endif; ?>
                <?php if ($discountFilter !== ''): ?><input type="hidden" name="discount" value="<?= h($discountFilter) ?>"><?php endif; ?>
                <?php if ($ratingFilter !== ''): ?><input type="hidden" name="rating" value="<?= h($ratingFilter) ?>"><?php endif; ?>
                <label for="sort-products">Sort by</label>
                <select id="sort-products" name="sort">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Recommended</option>
                    <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Popular</option>
                    <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: low to high</option>
                    <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: high to low</option>
                </select>
                <button class="sr-only" type="submit">Apply sort order</button>
            </form>
        </div>

        <nav class="shop-categories" aria-label="Shop categories">
            <a class="<?= $categorySlug === '' && count($selectedCategorySlugs) === 0 ? 'is-selected' : '' ?>" href="<?= h(app_url('shop.php')) ?>">All products</a>
            <?php foreach ($categories as $category): ?>
                <?php $isCategorySelected = $categorySlug === $category['slug'] || ($categorySlug === '' && count($selectedCategorySlugs) === 1 && in_array($category['slug'], $selectedCategorySlugs, true)); ?>
                <a class="<?= $isCategorySelected ? 'is-selected' : '' ?>" href="<?= h(app_url('shop.php?category=' . rawurlencode($category['slug']))) ?>"><?= h($category['name']) ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if (!$catalogueReady): ?>
            <div class="setup-notice" role="status"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><span>Start MySQL and import <code>database/schema.sql</code> to browse the product catalogue.</span></div>
        <?php elseif (!$categoryExists): ?>
            <div class="quiet-empty"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><p>This category could not be found.</p><a href="<?= h(app_url('shop.php')) ?>">Browse all products <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></div>
        <?php else: ?>
            <?php if ($filterError !== ''): ?><div class="account-message account-message-error" role="alert"><?= h($filterError) ?></div><?php endif; ?>
            <div class="shop-content-layout">
                <aside class="shop-filters" aria-label="Product filters">
                    <div class="shop-filters-heading">
                        <h2>Filters</h2>
                        <a href="<?= h($clearFiltersUrl) ?>">Clear all</a>
                    </div>
                    <form class="shop-filters-form" action="<?= h(app_url('shop.php')) ?>" method="get">
                        <?php if ($query !== ''): ?><input type="hidden" name="q" value="<?= h($query) ?>"><?php endif; ?>
                        <?php if ($sort !== ''): ?><input type="hidden" name="sort" value="<?= h($sort) ?>"><?php endif; ?>
                        <details class="shop-filter-group" open>
                            <summary>Categories</summary>
                            <div class="shop-filter-options">
                                <?php foreach ($categories as $category): ?>
                                    <label class="shop-filter-option">
                                        <input type="checkbox" name="categories[]" value="<?= h($category['slug']) ?>"<?= in_array($category['slug'], $selectedCategorySlugs, true) ? ' checked' : '' ?>>
                                        <span><?= h($category['name']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </details>

                        <details class="shop-filter-group" open>
                            <summary>Price</summary>
                            <div class="shop-price-inputs">
                                <label>
                                    <span class="sr-only">Minimum price in rupees</span>
                                    <span aria-hidden="true">₹</span>
                                    <input type="number" name="min_price" min="0" step="0.01" value="<?= h($minPriceInput) ?>" placeholder="<?= $priceBounds['minimum'] !== null ? h(number_format((float) $priceBounds['minimum'], 0)) : 'Min' ?>">
                                </label>
                                <span>to</span>
                                <label>
                                    <span class="sr-only">Maximum price in rupees</span>
                                    <span aria-hidden="true">₹</span>
                                    <input type="number" name="max_price" min="0" step="0.01" value="<?= h($maxPriceInput) ?>" placeholder="<?= $priceBounds['maximum'] !== null ? h(number_format((float) $priceBounds['maximum'], 0)) : 'Max' ?>">
                                </label>
                            </div>
                            <?php if ($priceBounds['minimum'] !== null && $priceBounds['maximum'] !== null): ?>
                                <p class="shop-price-range">Available: ₹<?= h(number_format((float) $priceBounds['minimum'], 0)) ?>–₹<?= h(number_format((float) $priceBounds['maximum'], 0)) ?></p>
                            <?php endif; ?>
                        </details>

                        <details class="shop-filter-group">
                            <summary>Brand / store</summary>
                            <div class="shop-filter-options">
                                <?php foreach ($availableBrands as $brand): ?>
                                    <label class="shop-filter-option">
                                        <input type="checkbox" name="brands[]" value="<?= h($brand) ?>"<?= in_array($brand, $selectedBrands, true) ? ' checked' : '' ?>>
                                        <span><?= h($brand) ?></span>
                                    </label>
                                <?php endforeach; ?>
                                <?php if (count($availableBrands) === 0): ?><span class="shop-filter-empty">No brands available.</span><?php endif; ?>
                            </div>
                        </details>

                        <details class="shop-filter-group"<?= $discountFilter !== '' ? ' open' : '' ?>>
                            <summary>Discount</summary>
                            <label class="shop-filter-select-label" for="filter-discount">Minimum discount</label>
                            <select id="filter-discount" name="discount">
                                <option value="">Any discount</option>
                                <option value="10" <?= $discountFilter === '10' ? 'selected' : '' ?>>10% and above</option>
                                <option value="20" <?= $discountFilter === '20' ? 'selected' : '' ?>>20% and above</option>
                                <option value="30" <?= $discountFilter === '30' ? 'selected' : '' ?>>30% and above</option>
                                <option value="50" <?= $discountFilter === '50' ? 'selected' : '' ?>>50% and above</option>
                            </select>
                        </details>

                        <details class="shop-filter-group"<?= $ratingFilter !== '' ? ' open' : '' ?>>
                            <summary>Customer ratings</summary>
                            <label class="shop-filter-select-label" for="filter-rating">Minimum rating</label>
                            <select id="filter-rating" name="rating">
                                <option value="">Any rating</option>
                                <option value="4" <?= $ratingFilter === '4' ? 'selected' : '' ?>>4★ and above</option>
                                <option value="3" <?= $ratingFilter === '3' ? 'selected' : '' ?>>3★ and above</option>
                            </select>
                        </details>
                        <button class="shop-filter-apply" type="submit">Apply filters <span><?= $activeFilterCount > 0 ? '(' . $activeFilterCount . ')' : '' ?></span></button>
                    </form>
                </aside>

                <div class="shop-results">
                    <p class="shop-results-count">
                        Showing <?= count($products) ?>
                        <?php if ($totalProducts > count($products)): ?>of <?= $totalProducts ?><?php endif; ?>
                        product<?= $totalProducts === 1 ? '' : 's' ?>
                    </p>
                    <?php if (count($products) > 0): ?>
                        <div class="product-grid">
                            <?php foreach ($products as $product): ?>
                                <article class="product-card">
                                    <div class="product-image">
                                        <a class="product-image-link" href="<?= h(app_url('product.php?id=' . (int) $product['id'])) ?>" aria-label="View details for <?= h($product['name']) ?>">
                                            <?php if (!empty($product['primary_image'])): ?>
                                                <img src="<?= h($product['primary_image']) ?>" alt="<?= h($product['name']) ?>" loading="lazy">
                                            <?php else: ?>
                                                <span class="product-image-fallback"><i class="fa-regular fa-image" aria-hidden="true"></i><span>Image coming soon</span></span>
                                            <?php endif; ?>
                                        </a>
                                        <?php if ((int) $product['sales_count'] > 0): ?><span class="product-badge">Bestseller</span><?php endif; ?>
                                        <span class="product-wishlist" aria-hidden="true"><i class="fa-regular fa-heart"></i></span>
                                    </div>
                                    <div class="product-meta"><span><?= h($product['category_name']) ?></span><span><?= h($product['shop_name']) ?></span></div>
                                    <h2><a href="<?= h(app_url('product.php?id=' . (int) $product['id'])) ?>"><?= h($product['name']) ?></a></h2>
                                    <div class="product-price">
                                        <span>₹<?= h(number_format((float) $product['price'], 0)) ?></span>
                                        <?php if ($product['compare_at_price'] !== null && (float) $product['compare_at_price'] > 0): ?>
                                            <del>₹<?= h(number_format((float) $product['compare_at_price'], 0)) ?></del>
                                            <span class="discount-label"><?= (int) round((1 - (float) $product['price'] / (float) $product['compare_at_price']) * 100) ?>% off</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ((int) $product['review_count'] > 0): ?><span class="product-rating"><i class="fa-solid fa-star" aria-hidden="true"></i> <?= h(number_format((float) $product['average_rating'], 1)) ?> <small>(<?= (int) $product['review_count'] ?>)</small></span><?php endif; ?>
                                    <span class="delivery-note"><i class="fa-solid fa-truck" aria-hidden="true"></i> Free delivery</span>
                                    <form class="product-cart-form" method="post" action="<?= h(app_url('cart.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="add">
                                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                        <button type="submit"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> Add to cart</button>
                                    </form>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="quiet-empty shop-empty">
                            <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                            <p><?= $activeFilterCount > 0 || $discountFilter !== '' || $ratingFilter !== '' ? 'No products match these filters. Try changing or clearing a filter.' : ($query !== '' ? 'No products match your search in this category yet.' : 'No products in this category yet. Check back soon for new arrivals.') ?></p>
                            <a href="<?= h($clearFiltersUrl) ?>">Clear filters <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
