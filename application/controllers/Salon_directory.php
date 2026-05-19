<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Salon_directory controller.
 *
 * Müşteri tarafı salon arama ve berber listeleme sayfalarını yönetir.
 *
 * Akış:
 *   /          → Salon listesi + arama
 *   /salon/slug → Salondaki berberler
 *
 * @package Controllers
 */
class Salon_directory extends EA_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('salons_model');
    }

    /**
     * Ana sayfa — salon arama ve listeleme.
     */
    public function index(): void
    {
        if (!is_app_installed()) {
            redirect('installation');
            return;
        }

        $keyword = trim((string) $this->input->get('q', true));
        $salons  = $this->salons_model->get_active($keyword);

        html_vars([
            'page_title'   => setting('company_name') . ' — Berber Ara',
            'keyword'      => $keyword,
            'salons'       => $salons,
            'company_name' => setting('company_name'),
        ]);

        $this->load->view('salon/directory');
    }

    /**
     * Salon detay sayfası — salondaki berberler.
     *
     * @param string $slug Salon slug'ı
     */
    public function show(string $slug): void
    {
        if (!is_app_installed()) {
            redirect('installation');
            return;
        }

        $salon = $this->salons_model->find_by_slug($slug);

        if (!$salon) {
            show_404();
            return;
        }

        $providers = $this->salons_model->get_providers($salon['id']);

        html_vars([
            'page_title'   => $salon['name'] . ' — Berber Seç',
            'salon'        => $salon,
            'providers'    => $providers,
            'company_name' => setting('company_name'),
        ]);

        $this->load->view('salon/providers');
    }
}
