<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261209123536 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE adhesion_fonds ADD CONSTRAINT FK_3C39BC82A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE adhesion_fonds ADD CONSTRAINT FK_3C39BC826A99F74A FOREIGN KEY (membre_id) REFERENCES membre (id)');
        $this->addSql('ALTER TABLE adhesion_fonds ADD CONSTRAINT FK_3C39BC82B09EE6AE FOREIGN KEY (fonds_id) REFERENCES fonds (id)');
        $this->addSql('ALTER TABLE echeance_regul ADD CONSTRAINT FK_61A98C24E899029B FOREIGN KEY (plan_id) REFERENCES plan_regularisation (id)');
        $this->addSql('ALTER TABLE fonds CHANGE fonds_autovente fonds_autovente VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE fonds ADD CONSTRAINT FK_39C1FAAAA76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE membre ADD CONSTRAINT FK_F6B4FB29FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE membre ADD CONSTRAINT FK_F6B4FB29FEE4ED82 FOREIGN KEY (cree_part_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE plan_regularisation ADD CONSTRAINT FK_174F4F5DA76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE plan_regularisation ADD CONSTRAINT FK_174F4F5D6A99F74A FOREIGN KEY (membre_id) REFERENCES membre (id)');
        $this->addSql('ALTER TABLE plan_regularisation ADD CONSTRAINT FK_174F4F5DB09EE6AE FOREIGN KEY (fonds_id) REFERENCES fonds (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE adhesion_fonds DROP FOREIGN KEY FK_3C39BC82A76ED395');
        $this->addSql('ALTER TABLE adhesion_fonds DROP FOREIGN KEY FK_3C39BC826A99F74A');
        $this->addSql('ALTER TABLE adhesion_fonds DROP FOREIGN KEY FK_3C39BC82B09EE6AE');
        $this->addSql('ALTER TABLE echeance_regul DROP FOREIGN KEY FK_61A98C24E899029B');
        $this->addSql('ALTER TABLE fonds DROP FOREIGN KEY FK_39C1FAAAA76ED395');
        $this->addSql('ALTER TABLE fonds CHANGE fonds_autovente fonds_autovente TINYINT NOT NULL');
        $this->addSql('ALTER TABLE membre DROP FOREIGN KEY FK_F6B4FB29FB88E14F');
        $this->addSql('ALTER TABLE membre DROP FOREIGN KEY FK_F6B4FB29FEE4ED82');
        $this->addSql('ALTER TABLE plan_regularisation DROP FOREIGN KEY FK_174F4F5DA76ED395');
        $this->addSql('ALTER TABLE plan_regularisation DROP FOREIGN KEY FK_174F4F5D6A99F74A');
        $this->addSql('ALTER TABLE plan_regularisation DROP FOREIGN KEY FK_174F4F5DB09EE6AE');
    }
}
