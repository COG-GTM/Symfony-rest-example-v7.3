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
        // keeps a matching index schema:update already built; rebuilds an invalid one left by an interrupted concurrent build
        $existing = $this->existingIndex();
        $this->abortIf($existing !== false && $existing['state'] === 'other', 'idx_post_created_at exists in post\'s schema but is not a btree on post (created_at)');
        if ($existing !== false && $existing['state'] === 'valid') {
            return;
        }
        if ($existing !== false) {
            $this->addSql('DROP INDEX CONCURRENTLY ' . $existing['name']);
        }
        $this->addSql('CREATE INDEX CONCURRENTLY idx_post_created_at ON post (created_at)');
    }

    public function down(Schema $schema): void
    {
        $existing = $this->existingIndex();
        $this->abortIf($existing !== false && $existing['state'] === 'other', 'idx_post_created_at exists in post\'s schema but is not a btree on post (created_at)');
        if ($existing !== false) {
            $this->addSql('DROP INDEX CONCURRENTLY ' . $existing['name']);
        }
    }

    // looks in post's own schema, where CREATE INDEX puts it; no row when post does not exist yet (fresh database, dry run)
    private function existingIndex(): array|false
    {
        return $this->connection->fetchAssociative(
            "SELECT quote_ident(n.nspname) || '.idx_post_created_at' AS name,
                    CASE WHEN i.indrelid <> to_regclass('post') THEN 'other'
                         WHEN NOT i.indisvalid THEN 'invalid'
                         WHEN pg_get_indexdef(c.oid) LIKE '% USING btree (created_at)' THEN 'valid'
                         ELSE 'other' END AS state
             FROM pg_class c
             JOIN pg_index i ON i.indexrelid = c.oid
             JOIN pg_namespace n ON n.oid = c.relnamespace
             WHERE c.relname = 'idx_post_created_at'
               AND c.relnamespace = (SELECT relnamespace FROM pg_class WHERE oid = to_regclass('post'))"
        );
    }
}
