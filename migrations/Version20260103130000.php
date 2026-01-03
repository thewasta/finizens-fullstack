<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260103130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create orders table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            portfolio_id INT NOT NULL,
            allocation_id INT NOT NULL,
            shares INT NOT NULL CHECK (shares > 0),
            type ENUM(\'buy\', \'sell\') NOT NULL,
            status ENUM(\'pending\', \'completed\', \'canceled\') NOT NULL DEFAULT \'pending\',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_orders_portfolio_id (portfolio_id),
            INDEX idx_orders_portfolio_created (portfolio_id, created_at DESC),
            INDEX idx_orders_status (status),
            INDEX idx_orders_portfolio_allocation (portfolio_id, allocation_id),
            CONSTRAINT fk_orders_portfolio FOREIGN KEY (portfolio_id) REFERENCES portfolios(id) ON DELETE RESTRICT
        )');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE orders');
    }
}
