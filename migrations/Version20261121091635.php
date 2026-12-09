<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261121091635 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE echeance_regul (id INT AUTO_INCREMENT NOT NULL, rang VARCHAR(50) NOT NULL, montant DOUBLE PRECISION NOT NULL, statut VARCHAR(20) NOT NULL, date_reglement DATE NOT NULL, plan_id INT DEFAULT NULL, INDEX IDX_61A98C24E899029B (plan_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE fonds (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(50) NOT NULL, libelle VARCHAR(255) NOT NULL, description VARCHAR(255) NOT NULL, nature VARCHAR(255) NOT NULL, statut VARCHAR(255) NOT NULL, ordre_affichage VARCHAR(100) NOT NULL, mise_initiale DOUBLE PRECISION NOT NULL, cle_droits VARCHAR(50) NOT NULL, mode_valorisation VARCHAR(100) NOT NULL, se_vend TINYINT NOT NULL, duree_max VARCHAR(20) NOT NULL, mise_aprix DOUBLE PRECISION NOT NULL, taux_plafond_statutaire DOUBLE PRECISION NOT NULL, plafond_achat DOUBLE PRECISION NOT NULL, unicite_dette TINYINT NOT NULL, groupe_alternance VARCHAR(100) NOT NULL, dest_interets VARCHAR(100) NOT NULL, fonds_autovente TINYINT NOT NULL, forfait_defaut DOUBLE PRECISION NOT NULL, rand_cascade INT NOT NULL, charges_avant_vente DOUBLE PRECISION NOT NULL, transfert_cloture VARCHAR(50) NOT NULL, seuil_tresorerie DOUBLE PRECISION NOT NULL, seuil_plancher DOUBLE PRECISION NOT NULL, objets_finances VARCHAR(100) NOT NULL, rss_exigee VARCHAR(20) NOT NULL, fonds_modele VARCHAR(50) NOT NULL, resolution_creation VARCHAR(255) NOT NULL, date_ouverture DATE NOT NULL, solde_disponible DOUBLE PRECISION NOT NULL, encours DOUBLE PRECISION NOT NULL, user_id INT DEFAULT NULL, INDEX IDX_39C1FAAAA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE echeance_regul ADD CONSTRAINT FK_61A98C24E899029B FOREIGN KEY (plan_id) REFERENCES plan_regularisation (id)');
        $this->addSql('ALTER TABLE fonds ADD CONSTRAINT FK_39C1FAAAA76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE adhesion_fonds ADD fonds_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE adhesion_fonds ADD CONSTRAINT FK_3C39BC82A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE adhesion_fonds ADD CONSTRAINT FK_3C39BC826A99F74A FOREIGN KEY (membre_id) REFERENCES membre (id)');
        $this->addSql('ALTER TABLE adhesion_fonds ADD CONSTRAINT FK_3C39BC82B09EE6AE FOREIGN KEY (fonds_id) REFERENCES fonds (id)');
        $this->addSql('CREATE INDEX IDX_3C39BC82B09EE6AE ON adhesion_fonds (fonds_id)');
        $this->addSql('ALTER TABLE membre ADD CONSTRAINT FK_F6B4FB29FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE membre ADD CONSTRAINT FK_F6B4FB29FEE4ED82 FOREIGN KEY (cree_part_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE plan_regularisation ADD fonds_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE plan_regularisation ADD CONSTRAINT FK_174F4F5DA76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE plan_regularisation ADD CONSTRAINT FK_174F4F5D6A99F74A FOREIGN KEY (membre_id) REFERENCES membre (id)');
        $this->addSql('ALTER TABLE plan_regularisation ADD CONSTRAINT FK_174F4F5DB09EE6AE FOREIGN KEY (fonds_id) REFERENCES fonds (id)');
        $this->addSql('CREATE INDEX IDX_174F4F5DB09EE6AE ON plan_regularisation (fonds_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE echeance_regul DROP FOREIGN KEY FK_61A98C24E899029B');
        $this->addSql('ALTER TABLE fonds DROP FOREIGN KEY FK_39C1FAAAA76ED395');
        $this->addSql('DROP TABLE echeance_regul');
        $this->addSql('DROP TABLE fonds');
        $this->addSql('ALTER TABLE adhesion_fonds DROP FOREIGN KEY FK_3C39BC82A76ED395');
        $this->addSql('ALTER TABLE adhesion_fonds DROP FOREIGN KEY FK_3C39BC826A99F74A');
        $this->addSql('ALTER TABLE adhesion_fonds DROP FOREIGN KEY FK_3C39BC82B09EE6AE');
        $this->addSql('DROP INDEX IDX_3C39BC82B09EE6AE ON adhesion_fonds');
        $this->addSql('ALTER TABLE adhesion_fonds DROP fonds_id');
        $this->addSql('ALTER TABLE membre DROP FOREIGN KEY FK_F6B4FB29FB88E14F');
        $this->addSql('ALTER TABLE membre DROP FOREIGN KEY FK_F6B4FB29FEE4ED82');
        $this->addSql('ALTER TABLE plan_regularisation DROP FOREIGN KEY FK_174F4F5DA76ED395');
        $this->addSql('ALTER TABLE plan_regularisation DROP FOREIGN KEY FK_174F4F5D6A99F74A');
        $this->addSql('ALTER TABLE plan_regularisation DROP FOREIGN KEY FK_174F4F5DB09EE6AE');
        $this->addSql('DROP INDEX IDX_174F4F5DB09EE6AE ON plan_regularisation');
        $this->addSql('ALTER TABLE plan_regularisation DROP fonds_id');
    }
}
