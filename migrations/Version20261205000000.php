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

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX idx_post_created_at ON post (created_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_post_created_at');
    }
}
