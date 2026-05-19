<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Migration: Salon tablosu oluştur ve kullanıcılara salon bağlantısı ekle.
 */
class Migration_Create_salons_table extends CI_Migration
{
    public function up(): void
    {
        // ea_salons tablosu
        $this->dbforge->add_field([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => '20',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => '256',
                'null'       => false,
            ],
            'slug' => [
                'type'       => 'VARCHAR',
                'constraint' => '256',
                'null'       => false,
            ],
            'phone' => [
                'type'       => 'VARCHAR',
                'constraint' => '64',
                'null'       => true,
            ],
            'address' => [
                'type'       => 'VARCHAR',
                'constraint' => '512',
                'null'       => true,
            ],
            'city' => [
                'type'       => 'VARCHAR',
                'constraint' => '256',
                'null'       => true,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => '1',
                'default'    => 1,
            ],
            'create_datetime' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'update_datetime' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->dbforge->add_key('id', true);
        $this->dbforge->add_key('slug');
        $this->dbforge->create_table('salons', true, ['engine' => 'InnoDB']);

        // ea_users tablosuna id_salon kolonu ekle
        $this->dbforge->add_column('users', [
            'id_salon' => [
                'type'       => 'BIGINT',
                'constraint' => '20',
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'id_roles',
            ],
        ]);

        // Foreign key
        $this->db->query('
            ALTER TABLE `' . $this->db->dbprefix('users') . '`
            ADD CONSTRAINT `fk_users_salon`
            FOREIGN KEY (`id_salon`)
            REFERENCES `' . $this->db->dbprefix('salons') . '` (`id`)
            ON DELETE SET NULL ON UPDATE CASCADE
        ');
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE `' . $this->db->dbprefix('users') . '` DROP FOREIGN KEY `fk_users_salon`');
        $this->dbforge->drop_column('users', 'id_salon');
        $this->dbforge->drop_table('salons', true);
    }
}
