<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validation.php';

function catalog_categories(): array
{
    return db_fetch_all(
        'SELECT category_id, name, description
         FROM categories
         ORDER BY name ASC'
    );
}

function catalog_get_category(int $categoryId): ?array
{
    return db_fetch(
        'SELECT category_id, name, description
         FROM categories
         WHERE category_id = :category_id',
        ['category_id' => $categoryId]
    );
}

function catalog_get_product(int $productId): ?array
{
    return db_fetch(
        'SELECT p.product_id, p.name, p.description, p.price, p.stock_quantity, p.image_url,
                p.category_id, p.created_at, c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON c.category_id = p.category_id
         WHERE p.product_id = :product_id',
        ['product_id' => $productId]
    );
}

function catalog_find_product(int $productId): ?array
{
    return catalog_get_product($productId);
}

function catalog_featured_products(int $limit = 6): array
{
    $limit = max(1, min(6, $limit));
    $statement = db()->prepare(
        'SELECT p.product_id, p.name, p.description, p.price, p.stock_quantity, p.image_url,
                p.category_id, c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON c.category_id = p.category_id
         ORDER BY p.created_at DESC, p.product_id DESC
         LIMIT :limit'
    );
    $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
    $statement->execute();

    return $statement->fetchAll();
}

function catalog_filters_from_query(array $query, array &$errors = []): array
{
    $filters = [
        'q' => validate_optional_string($query, 'q', 'Search', $errors, 100),
        'category_id' => validate_optional_int_field($query, 'category_id', 'Category', $errors, 1),
        'sort' => validate_enum_field($query, 'sort', 'Sort', $errors, ['price_asc', 'price_desc'], false),
    ];

    if ($filters['category_id'] !== null && catalog_get_category((int) $filters['category_id']) === null) {
        validation_add_error($errors, 'category_id', 'Selected category was not found.');
    }

    return $filters;
}

function catalog_products(array $filters = []): array
{
    $where = [];
    $params = [];

    if (!empty($filters['q'])) {
        $where[] = '(p.name LIKE :query OR p.description LIKE :query)';
        $params['query'] = '%' . $filters['q'] . '%';
    }

    if (!empty($filters['category_id'])) {
        $where[] = 'p.category_id = :category_id';
        $params['category_id'] = (int) $filters['category_id'];
    }

    $orderBy = match ($filters['sort'] ?? null) {
        'price_asc' => 'p.price ASC, p.name ASC',
        'price_desc' => 'p.price DESC, p.name ASC',
        default => 'p.created_at DESC, p.product_id DESC',
    };

    $sql = 'SELECT p.product_id, p.name, p.description, p.price, p.stock_quantity, p.image_url,
                   p.category_id, p.created_at, c.name AS category_name
            FROM products p
            LEFT JOIN categories c ON c.category_id = p.category_id';

    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' ORDER BY ' . $orderBy;

    return db_fetch_all($sql, $params);
}

function catalog_search_products(array $filters = []): array
{
    return catalog_products($filters);
}

function catalog_validate_product_payload(array $source): array
{
    $errors = [];
    $values = [
        'name' => validate_required_string($source, 'name', 'Product name', $errors, 2, 150),
        'description' => validate_optional_string($source, 'description', 'Description', $errors, 5000),
        'price' => validate_money_field($source, 'price', 'Price', $errors, 0.01),
        'stock_quantity' => validate_int_field($source, 'stock_quantity', 'Stock quantity', $errors, 0),
        'image_url' => validate_optional_string($source, 'image_url', 'Image URL', $errors, 255),
        'category_id' => validate_optional_int_field($source, 'category_id', 'Category', $errors, 1),
    ];

    if ($values['category_id'] !== null && catalog_get_category((int) $values['category_id']) === null) {
        validation_add_error($errors, 'category_id', 'Selected category was not found.');
    }

    return ['values' => $values, 'errors' => $errors];
}

function catalog_create_product(array $values): int
{
    db_execute(
        'INSERT INTO products (name, description, price, stock_quantity, image_url, category_id)
         VALUES (:name, :description, :price, :stock_quantity, :image_url, :category_id)',
        [
            'name' => $values['name'],
            'description' => $values['description'] !== '' ? $values['description'] : null,
            'price' => $values['price'],
            'stock_quantity' => $values['stock_quantity'],
            'image_url' => $values['image_url'] !== '' ? $values['image_url'] : null,
            'category_id' => $values['category_id'],
        ]
    );

    return db_insert_id();
}

function catalog_update_product(int $productId, array $values): bool
{
    return db_execute(
        'UPDATE products
         SET name = :name,
             description = :description,
             price = :price,
             stock_quantity = :stock_quantity,
             image_url = :image_url,
             category_id = :category_id
         WHERE product_id = :product_id',
        [
            'product_id' => $productId,
            'name' => $values['name'],
            'description' => $values['description'] !== '' ? $values['description'] : null,
            'price' => $values['price'],
            'stock_quantity' => $values['stock_quantity'],
            'image_url' => $values['image_url'] !== '' ? $values['image_url'] : null,
            'category_id' => $values['category_id'],
        ]
    ) > 0;
}

function catalog_product_has_order_items(int $productId): bool
{
    $row = db_fetch(
        'SELECT COUNT(*) AS total FROM order_items WHERE product_id = :product_id',
        ['product_id' => $productId]
    );

    return (int) ($row['total'] ?? 0) > 0;
}
