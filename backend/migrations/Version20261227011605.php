<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * 会員、アーティスト、曲のテーブル
 */
final class Version20261227011605 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'members、artists、songs を作る';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE artists (id BIGINT UNSIGNED AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, member_id BIGINT UNSIGNED NOT NULL, UNIQUE INDEX uniq_artists_member_name (member_id, name), INDEX IDX_68D3801E7597D3FE (member_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_as_cs`');
        $this->addSql('CREATE TABLE members (id BIGINT UNSIGNED AUTO_INCREMENT NOT NULL, name VARCHAR(50) NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, roles JSON NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX uniq_members_email (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_as_cs`');
        $this->addSql('CREATE TABLE songs (id BIGINT UNSIGNED AUTO_INCREMENT NOT NULL, title VARCHAR(100) NOT NULL, status VARCHAR(20) NOT NULL, memo TEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, artist_id BIGINT UNSIGNED NOT NULL, UNIQUE INDEX uniq_songs_artist_title (artist_id, title), INDEX IDX_BAECB19BB7970CF8 (artist_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_as_cs`');
        $this->addSql('ALTER TABLE artists ADD CONSTRAINT FK_68D3801E7597D3FE FOREIGN KEY (member_id) REFERENCES members (id)');
        $this->addSql('ALTER TABLE songs ADD CONSTRAINT FK_BAECB19BB7970CF8 FOREIGN KEY (artist_id) REFERENCES artists (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE artists DROP FOREIGN KEY FK_68D3801E7597D3FE');
        $this->addSql('ALTER TABLE songs DROP FOREIGN KEY FK_BAECB19BB7970CF8');
        $this->addSql('DROP TABLE artists');
        $this->addSql('DROP TABLE members');
        $this->addSql('DROP TABLE songs');
    }
}
