<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Genel berber araması ve randevu sayfasına yönlendirme.
 *
 * Sağlayıcılar Easy!Appointments içinde "provider" kaydıdır; arama bu kayıtlar üzerinden yapılır.
 */
class Berber_directory extends EA_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('providers_model');
    }

    /**
     * Arama formu ve sonuç listesi (?q=kelime).
     */
    public function index(): void
    {
        if (!is_app_installed()) {
            redirect('installation');
            return;
        }

        $keyword = trim((string) $this->input->get('q', true));
        $providers = [];

        if ($keyword !== '') {
            $providers = $this->providers_model->search($keyword, 50);
        } else {
            $providers = $this->providers_model->get_available_providers(true);
        }

        $providers = array_values(array_filter($providers, static function (array $p): bool {
            // Sadece herkese açık ve en az bir hizmete bağlı sağlayıcıları listele.
            return empty($p['is_private']) && !empty($p['services']);
        }));

        $company_name = setting('company_name');

        html_vars([
            'page_title' => 'Berber ara — ' . $company_name,
            'keyword' => $keyword,
            'providers' => $providers,
            'company_name' => $company_name,
        ]);

        $this->load->view('berber/directory');
    }
}
