<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261205000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Index post.created_at for the newest-first post list';
    }

    // CONCURRENTLY keeps post reads and writes unblocked while the index builds or drops; it cannot run in a transaction
    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        // keeps a valid index schema:update already built; rebuilds an invalid one left by an interrupted concurrent build
        $existing = $this->connection->fetchOne(
            "SELECT CASE WHEN i.indisvalid THEN 'valid' ELSE 'invalid' END FROM pg_index i JOIN pg_class c ON c.oid = i.indexrelid WHERE c.relname = 'idx_post_created_at'"
        );
        if ($existing === 'valid') {
            return;
        }
        if ($existing === 'invalid') {
            $this->addSql('DROP INDEX CONCURRENTLY idx_post_created_at');
        }
        $this->addSql('CREATE INDEX CONCURRENTLY idx_post_created_at ON post (created_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX CONCURRENTLY IF EXISTS idx_post_created_at');
    }
}
