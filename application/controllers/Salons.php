<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Salons controller.
 *
 * Admin panelinde salon yönetimini sağlar.
 *
 * @package Controllers
 */
class Salons extends EA_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('salons_model');
        $this->load->model('providers_model');
    }

    /**
     * Salon listesi sayfası.
     */
    public function index(): void
    {
        session(['dest_url' => site_url('salons')]);

        if (cannot('view', PRIV_SYSTEM_SETTINGS)) {
            if (session('user_id')) {
                abort(403, 'Forbidden');
            }
            redirect('login');
            return;
        }

        $salons = $this->salons_model->get_active();

        script_vars([
            'salons' => $salons,
        ]);

        html_vars([
            'page_title'   => 'Salonlar',
            'active_menu'  => 'salons',
            'user_display_name' => $this->accounts->get_user_display_name(session('user_id')),
        ]);

        $this->load->view('pages/salons');
    }

    /**
     * Salon kaydet (insert veya update).
     */
    public function save(): void
    {
        try {
            if (cannot('edit', PRIV_SYSTEM_SETTINGS)) {
                throw new RuntimeException('Bu işlem için yetkiniz yok.');
            }

            $salon = request('salon');

            $id = $this->salons_model->save($salon);

            json_response(['success' => true, 'id' => $id]);
        } catch (Throwable $e) {
            json_exception($e);
        }
    }

    /**
     * Salon sil.
     */
    public function destroy(int $id): void
    {
        try {
            if (cannot('delete', PRIV_SYSTEM_SETTINGS)) {
                throw new RuntimeException('Bu işlem için yetkiniz yok.');
            }

            $this->salons_model->delete($id);

            json_response(['success' => true]);
        } catch (Throwable $e) {
            json_exception($e);
        }
    }

    /**
     * Salona provider ata.
     */
    public function assign_provider(): void
    {
        try {
            if (cannot('edit', PRIV_SYSTEM_SETTINGS)) {
                throw new RuntimeException('Bu işlem için yetkiniz yok.');
            }

            $salon_id    = (int) request('salon_id');
            $provider_id = (int) request('provider_id');

            if (!$salon_id || !$provider_id) {
                throw new InvalidArgumentException('Salon ve berber ID zorunludur.');
            }

            $this->db->update('ea_users', ['id_salon' => $salon_id], ['id' => $provider_id]);

            json_response(['success' => true]);
        } catch (Throwable $e) {
            json_exception($e);
        }
    }

    /**
     * Provider'ın salon bağlantısını kaldır.
     */
    public function unassign_provider(): void
    {
        try {
            if (cannot('edit', PRIV_SYSTEM_SETTINGS)) {
                throw new RuntimeException('Bu işlem için yetkiniz yok.');
            }

            $provider_id = (int) request('provider_id');

            if (!$provider_id) {
                throw new InvalidArgumentException('Berber ID zorunludur.');
            }

            $this->db->update('ea_users', ['id_salon' => null], ['id' => $provider_id]);

            json_response(['success' => true]);
        } catch (Throwable $e) {
            json_exception($e);
        }
    }

    /**
     * Tüm provider'ları döndür (salon atama için).
     */
    public function get_providers(): void
    {
        try {
            if (cannot('view', PRIV_SYSTEM_SETTINGS)) {
                throw new RuntimeException('Bu işlem için yetkiniz yok.');
            }

            $providers = $this->db
                ->select('u.id, u.first_name, u.last_name, u.email, u.id_salon, s.name as salon_name')
                ->from('ea_users u')
                ->join('ea_roles r', 'r.id = u.id_roles', 'inner')
                ->join('ea_salons s', 's.id = u.id_salon', 'left')
                ->where('r.slug', 'provider')
                ->order_by('u.first_name ASC')
                ->get()
                ->result_array();

            json_response($providers);
        } catch (Throwable $e) {
            json_exception($e);
        }
    }
}
