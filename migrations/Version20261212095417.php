<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261212095417 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE audit_log (id INT AUTO_INCREMENT NOT NULL, action VARCHAR(100) NOT NULL, entity_id INT DEFAULT NULL, context JSON NOT NULL, auteur VARCHAR(180) DEFAULT NULL, created_at DATETIME NOT NULL, INDEX idx_audit_action_entity (action, entity_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE cotitulaire_part (id INT AUTO_INCREMENT NOT NULL, quote_part_pourcent NUMERIC(6, 2) NOT NULL, est_porteur TINYINT NOT NULL, part_tontine_id INT NOT NULL, membre_id INT NOT NULL, INDEX IDX_86B93E2EEBC04C39 (part_tontine_id), INDEX IDX_86B93E2E6A99F74A (membre_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE parametre_systeme (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(100) NOT NULL, valeur VARCHAR(255) NOT NULL, description VARCHAR(255) DEFAULT NULL, UNIQUE INDEX uniq_parametre_code (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE part_tontine (id INT AUTO_INCREMENT NOT NULL, nombre_parts NUMERIC(6, 2) NOT NULL, equivalent_parts NUMERIC(6, 2) NOT NULL, est_indivision TINYINT NOT NULL, statut VARCHAR(20) NOT NULL, est_servie TINYINT NOT NULL, servie_le DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, cycle_id INT NOT NULL, membre_porteur_id INT NOT NULL, INDEX IDX_BF4ABC745EC1162 (cycle_id), INDEX IDX_BF4ABC74BCCFE35 (membre_porteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tontine_cycle (id INT AUTO_INCREMENT NOT NULL, libelle VARCHAR(120) NOT NULL, statut VARCHAR(20) NOT NULL, montant_part NUMERIC(15, 2) NOT NULL, duree_seances INT NOT NULL, enchere_mise_aprix NUMERIC(15, 2) NOT NULL, enchere_plafond_part NUMERIC(15, 2) NOT NULL, nb_beneficiaires_cible INT NOT NULL, nb_beneficiaires_max INT NOT NULL, total_parts_souscrites NUMERIC(10, 2) NOT NULL, total_parts_servies NUMERIC(10, 2) NOT NULL, solde_reserve_tontine NUMERIC(15, 2) NOT NULL, date_debut DATE NOT NULL, date_fin_prevue DATE NOT NULL, ouvert_le DATETIME DEFAULT NULL, cloture_le DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE cotitulaire_part ADD CONSTRAINT FK_86B93E2EEBC04C39 FOREIGN KEY (part_tontine_id) REFERENCES part_tontine (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE cotitulaire_part ADD CONSTRAINT FK_86B93E2E6A99F74A FOREIGN KEY (membre_id) REFERENCES membre (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE part_tontine ADD CONSTRAINT FK_BF4ABC745EC1162 FOREIGN KEY (cycle_id) REFERENCES tontine_cycle (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE part_tontine ADD CONSTRAINT FK_BF4ABC74BCCFE35 FOREIGN KEY (membre_porteur_id) REFERENCES membre (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE adhesion_fonds ADD CONSTRAINT FK_3C39BC82A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE adhesion_fonds ADD CONSTRAINT FK_3C39BC826A99F74A FOREIGN KEY (membre_id) REFERENCES membre (id)');
        $this->addSql('ALTER TABLE adhesion_fonds ADD CONSTRAINT FK_3C39BC82B09EE6AE FOREIGN KEY (fonds_id) REFERENCES fonds (id)');
        $this->addSql('ALTER TABLE echeance_regul ADD CONSTRAINT FK_61A98C24E899029B FOREIGN KEY (plan_id) REFERENCES plan_regularisation (id)');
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
        $this->addSql('ALTER TABLE cotitulaire_part DROP FOREIGN KEY FK_86B93E2EEBC04C39');
        $this->addSql('ALTER TABLE cotitulaire_part DROP FOREIGN KEY FK_86B93E2E6A99F74A');
        $this->addSql('ALTER TABLE part_tontine DROP FOREIGN KEY FK_BF4ABC745EC1162');
        $this->addSql('ALTER TABLE part_tontine DROP FOREIGN KEY FK_BF4ABC74BCCFE35');
        $this->addSql('DROP TABLE audit_log');
        $this->addSql('DROP TABLE cotitulaire_part');
        $this->addSql('DROP TABLE parametre_systeme');
        $this->addSql('DROP TABLE part_tontine');
        $this->addSql('DROP TABLE tontine_cycle');
        $this->addSql('ALTER TABLE adhesion_fonds DROP FOREIGN KEY FK_3C39BC82A76ED395');
        $this->addSql('ALTER TABLE adhesion_fonds DROP FOREIGN KEY FK_3C39BC826A99F74A');
        $this->addSql('ALTER TABLE adhesion_fonds DROP FOREIGN KEY FK_3C39BC82B09EE6AE');
        $this->addSql('ALTER TABLE echeance_regul DROP FOREIGN KEY FK_61A98C24E899029B');
        $this->addSql('ALTER TABLE fonds DROP FOREIGN KEY FK_39C1FAAAA76ED395');
        $this->addSql('ALTER TABLE membre DROP FOREIGN KEY FK_F6B4FB29FB88E14F');
        $this->addSql('ALTER TABLE membre DROP FOREIGN KEY FK_F6B4FB29FEE4ED82');
        $this->addSql('ALTER TABLE plan_regularisation DROP FOREIGN KEY FK_174F4F5DA76ED395');
        $this->addSql('ALTER TABLE plan_regularisation DROP FOREIGN KEY FK_174F4F5D6A99F74A');
        $this->addSql('ALTER TABLE plan_regularisation DROP FOREIGN KEY FK_174F4F5DB09EE6AE');
    }
}
