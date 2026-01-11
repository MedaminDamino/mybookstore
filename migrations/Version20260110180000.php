<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260110180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create bookstore domain tables.';
    }

    public function up(Schema $schema): void
    {
        $users = $schema->createTable('users');
        $users->addColumn('id', 'integer', ['autoincrement' => true]);
        $users->addColumn('email', 'string', ['length' => 180]);
        $users->addColumn('roles', 'json');
        $users->addColumn('password', 'string', ['length' => 255]);
        $users->addColumn('first_name', 'string', ['length' => 80]);
        $users->addColumn('last_name', 'string', ['length' => 80]);
        $users->addColumn('phone', 'string', ['length' => 30, 'notnull' => false]);
        $users->addColumn('created_at', 'datetime_immutable');
        $users->addColumn('updated_at', 'datetime_immutable');
        $users->setPrimaryKey(['id']);
        $users->addUniqueIndex(['email'], 'uniq_users_email');

        $addresses = $schema->createTable('addresses');
        $addresses->addColumn('id', 'integer', ['autoincrement' => true]);
        $addresses->addColumn('user_id', 'integer');
        $addresses->addColumn('label', 'string', ['length' => 80]);
        $addresses->addColumn('full_name', 'string', ['length' => 120]);
        $addresses->addColumn('phone', 'string', ['length' => 30]);
        $addresses->addColumn('street', 'string', ['length' => 180]);
        $addresses->addColumn('city', 'string', ['length' => 80]);
        $addresses->addColumn('zip', 'string', ['length' => 20]);
        $addresses->addColumn('country', 'string', ['length' => 80]);
        $addresses->addColumn('is_default', 'boolean');
        $addresses->setPrimaryKey(['id']);
        $addresses->addIndex(['user_id'], 'idx_addresses_user');
        $addresses->addForeignKeyConstraint('users', ['user_id'], ['id'], ['onDelete' => 'CASCADE']);

        $authors = $schema->createTable('authors');
        $authors->addColumn('id', 'integer', ['autoincrement' => true]);
        $authors->addColumn('name', 'string', ['length' => 120]);
        $authors->addColumn('bio', 'text', ['notnull' => false]);
        $authors->setPrimaryKey(['id']);

        $publishers = $schema->createTable('publishers');
        $publishers->addColumn('id', 'integer', ['autoincrement' => true]);
        $publishers->addColumn('name', 'string', ['length' => 140]);
        $publishers->addColumn('description', 'text', ['notnull' => false]);
        $publishers->setPrimaryKey(['id']);

        $categories = $schema->createTable('categories');
        $categories->addColumn('id', 'integer', ['autoincrement' => true]);
        $categories->addColumn('name', 'string', ['length' => 120]);
        $categories->addColumn('slug', 'string', ['length' => 140]);
        $categories->setPrimaryKey(['id']);
        $categories->addUniqueIndex(['slug'], 'uniq_categories_slug');

        $books = $schema->createTable('books');
        $books->addColumn('id', 'integer', ['autoincrement' => true]);
        $books->addColumn('category_id', 'integer');
        $books->addColumn('publisher_id', 'integer');
        $books->addColumn('title', 'string', ['length' => 160]);
        $books->addColumn('isbn', 'string', ['length' => 20]);
        $books->addColumn('price', 'decimal', ['precision' => 10, 'scale' => 2]);
        $books->addColumn('stock', 'integer');
        $books->addColumn('description', 'text', ['notnull' => false]);
        $books->addColumn('cover_image_name', 'string', ['length' => 255, 'notnull' => false]);
        $books->addColumn('created_at', 'datetime_immutable');
        $books->addColumn('updated_at', 'datetime_immutable');
        $books->setPrimaryKey(['id']);
        $books->addIndex(['category_id'], 'idx_books_category');
        $books->addIndex(['publisher_id'], 'idx_books_publisher');
        $books->addForeignKeyConstraint('categories', ['category_id'], ['id']);
        $books->addForeignKeyConstraint('publishers', ['publisher_id'], ['id']);

        $bookAuthors = $schema->createTable('book_authors');
        $bookAuthors->addColumn('book_id', 'integer');
        $bookAuthors->addColumn('author_id', 'integer');
        $bookAuthors->setPrimaryKey(['book_id', 'author_id']);
        $bookAuthors->addIndex(['book_id'], 'idx_book_authors_book');
        $bookAuthors->addIndex(['author_id'], 'idx_book_authors_author');
        $bookAuthors->addForeignKeyConstraint('books', ['book_id'], ['id'], ['onDelete' => 'CASCADE']);
        $bookAuthors->addForeignKeyConstraint('authors', ['author_id'], ['id'], ['onDelete' => 'CASCADE']);

        $carts = $schema->createTable('carts');
        $carts->addColumn('id', 'integer', ['autoincrement' => true]);
        $carts->addColumn('user_id', 'integer');
        $carts->addColumn('status', 'string', ['length' => 20]);
        $carts->addColumn('created_at', 'datetime_immutable');
        $carts->addColumn('updated_at', 'datetime_immutable');
        $carts->setPrimaryKey(['id']);
        $carts->addIndex(['user_id'], 'idx_carts_user');
        $carts->addForeignKeyConstraint('users', ['user_id'], ['id']);

        $cartItems = $schema->createTable('cart_items');
        $cartItems->addColumn('id', 'integer', ['autoincrement' => true]);
        $cartItems->addColumn('cart_id', 'integer');
        $cartItems->addColumn('book_id', 'integer');
        $cartItems->addColumn('quantity', 'integer');
        $cartItems->addColumn('unit_price', 'decimal', ['precision' => 10, 'scale' => 2]);
        $cartItems->setPrimaryKey(['id']);
        $cartItems->addIndex(['cart_id'], 'idx_cart_items_cart');
        $cartItems->addIndex(['book_id'], 'idx_cart_items_book');
        $cartItems->addForeignKeyConstraint('carts', ['cart_id'], ['id'], ['onDelete' => 'CASCADE']);
        $cartItems->addForeignKeyConstraint('books', ['book_id'], ['id']);

        $orders = $schema->createTable('orders');
        $orders->addColumn('id', 'integer', ['autoincrement' => true]);
        $orders->addColumn('user_id', 'integer');
        $orders->addColumn('status', 'string', ['length' => 20]);
        $orders->addColumn('total', 'decimal', ['precision' => 10, 'scale' => 2]);
        $orders->addColumn('shipping_full_name', 'string', ['length' => 120]);
        $orders->addColumn('shipping_phone', 'string', ['length' => 30]);
        $orders->addColumn('shipping_street', 'string', ['length' => 180]);
        $orders->addColumn('shipping_city', 'string', ['length' => 80]);
        $orders->addColumn('shipping_zip', 'string', ['length' => 20]);
        $orders->addColumn('shipping_country', 'string', ['length' => 80]);
        $orders->addColumn('created_at', 'datetime_immutable');
        $orders->setPrimaryKey(['id']);
        $orders->addIndex(['user_id'], 'idx_orders_user');
        $orders->addForeignKeyConstraint('users', ['user_id'], ['id']);

        $orderItems = $schema->createTable('order_items');
        $orderItems->addColumn('id', 'integer', ['autoincrement' => true]);
        $orderItems->addColumn('order_id', 'integer');
        $orderItems->addColumn('book_title', 'string', ['length' => 160]);
        $orderItems->addColumn('unit_price', 'decimal', ['precision' => 10, 'scale' => 2]);
        $orderItems->addColumn('quantity', 'integer');
        $orderItems->setPrimaryKey(['id']);
        $orderItems->addIndex(['order_id'], 'idx_order_items_order');
        $orderItems->addForeignKeyConstraint('orders', ['order_id'], ['id'], ['onDelete' => 'CASCADE']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('order_items');
        $schema->dropTable('orders');
        $schema->dropTable('cart_items');
        $schema->dropTable('carts');
        $schema->dropTable('book_authors');
        $schema->dropTable('books');
        $schema->dropTable('categories');
        $schema->dropTable('publishers');
        $schema->dropTable('authors');
        $schema->dropTable('addresses');
        $schema->dropTable('users');
    }
}
