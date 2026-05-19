<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Salons model.
 *
 * Salon (kuaför işletmesi) kayıtlarını yönetir.
 *
 * @package Models
 */
class Salons_model extends EA_Model
{
    protected array $casts = [
        'id'        => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Tüm aktif salonları döndür.
     */
    public function get_active(string $keyword = ''): array
    {
        $this->db->where('is_active', 1);

        if ($keyword !== '') {
            $this->db->group_start();
            $this->db->like('name', $keyword);
            $this->db->or_like('city', $keyword);
            $this->db->or_like('address', $keyword);
            $this->db->group_end();
        }

        $salons = $this->db
            ->order_by('name ASC')
            ->get('ea_salons')
            ->result_array();

        foreach ($salons as &$salon) {
            $this->cast($salon);
            $salon['provider_count'] = $this->get_provider_count($salon['id']);
        }

        return $salons;
    }

    /**
     * Slug ile salon bul.
     */
    public function find_by_slug(string $slug): ?array
    {
        $salon = $this->db
            ->get_where('ea_salons', ['slug' => $slug, 'is_active' => 1])
            ->row_array();

        if (!$salon) {
            return null;
        }

        $this->cast($salon);

        return $salon;
    }

    /**
     * ID ile salon bul.
     */
    public function find(int $id): ?array
    {
        $salon = $this->db
            ->get_where('ea_salons', ['id' => $id])
            ->row_array();

        if (!$salon) {
            return null;
        }

        $this->cast($salon);

        return $salon;
    }

    /**
     * Salona ait aktif provider'ları döndür.
     */
    public function get_providers(int $salon_id): array
    {
        $role = $this->db->get_where('ea_roles', ['slug' => 'provider'])->row_array();

        if (empty($role)) {
            return [];
        }

        $providers = $this->db
            ->select('u.id, u.first_name, u.last_name, u.phone_number, u.email, u.notes, u.is_private')
            ->from('ea_users u')
            ->join('ea_services_providers sp', 'sp.id_users = u.id', 'inner')
            ->where('u.id_salon', $salon_id)
            ->where('u.id_roles', (int) $role['id'])
            ->where('u.is_private', 0)
            ->group_by('u.id')
            ->order_by('u.first_name ASC, u.last_name ASC')
            ->get()
            ->result_array();

        return $providers;
    }

    /**
     * Salondaki provider sayısını döndür.
     */
    public function get_provider_count(int $salon_id): int
    {
        $role = $this->db->get_where('ea_roles', ['slug' => 'provider'])->row_array();

        if (empty($role)) {
            return 0;
        }

        return (int) $this->db
            ->where('id_salon', $salon_id)
            ->where('id_roles', (int) $role['id'])
            ->where('is_private', 0)
            ->count_all_results('ea_users');
    }

    /**
     * Salon kaydet (insert veya update).
     */
    public function save(array $salon): int
    {
        $this->validate($salon);

        // Slug üret
        if (empty($salon['slug'])) {
            $salon['slug'] = $this->generate_slug($salon['name']);
        }

        if (empty($salon['id'])) {
            $salon['create_datetime'] = date('Y-m-d H:i:s');
            $salon['update_datetime'] = date('Y-m-d H:i:s');
            $this->db->insert('ea_salons', $salon);
            return (int) $this->db->insert_id();
        } else {
            $salon['update_datetime'] = date('Y-m-d H:i:s');
            $this->db->update('ea_salons', $salon, ['id' => $salon['id']]);
            return (int) $salon['id'];
        }
    }

    /**
     * Salon sil.
     */
    public function delete(int $id): void
    {
        // Provider'ların salon bağlantısını kaldır
        $this->db->update('ea_users', ['id_salon' => null], ['id_salon' => $id]);
        $this->db->delete('ea_salons', ['id' => $id]);
    }

    /**
     * Validasyon.
     */
    public function validate(array $salon): void
    {
        if (empty($salon['name'])) {
            throw new InvalidArgumentException('Salon adı zorunludur.');
        }
    }

    /**
     * Benzersiz slug üret.
     */
    public function generate_slug(string $name): string
    {
        $slug = mb_strtolower($name, 'UTF-8');

        // Türkçe karakterleri dönüştür
        $tr = ['ş', 'ğ', 'ü', 'ö', 'ı', 'ç', 'Ş', 'Ğ', 'Ü', 'Ö', 'İ', 'Ç'];
        $en = ['s', 'g', 'u', 'o', 'i', 'c', 's', 'g', 'u', 'o', 'i', 'c'];
        $slug = str_replace($tr, $en, $slug);

        // Alfanumerik olmayan karakterleri tire ile değiştir
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');

        // Benzersizlik kontrolü
        $base  = $slug;
        $count = 1;

        while ($this->db->get_where('ea_salons', ['slug' => $slug])->num_rows() > 0) {
            $slug = $base . '-' . $count;
            $count++;
        }

        return $slug;
    }
}
