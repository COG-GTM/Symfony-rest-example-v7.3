<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261205000000 extends AbstractMigration
{
    // resolved through search_path, like the unqualified CREATE/DROP below
    private const EXISTING_INDEX = "SELECT CASE WHEN i.indrelid <> 'post'::regclass THEN 'other' WHEN i.indisvalid THEN 'valid' ELSE 'invalid' END FROM pg_index i WHERE i.indexrelid = to_regclass('idx_post_created_at')";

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
        $existing = $this->connection->fetchOne(self::EXISTING_INDEX);
        $this->abortIf($existing === 'other', 'idx_post_created_at already exists on a table other than post');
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
        $this->abortIf($this->connection->fetchOne(self::EXISTING_INDEX) === 'other', 'idx_post_created_at belongs to a table other than post');
        $this->addSql('DROP INDEX CONCURRENTLY IF EXISTS idx_post_created_at');
    }
}
