<?php defined('BASEPATH') or exit('No direct script access allowed');

/* ----------------------------------------------------------------------------
 * Berber Randevu Sistemi
 *
 * Basitleştirilmiş berber randevu controller'ı.
 * Easy!Appointments altyapısını kullanır.
 * ---------------------------------------------------------------------------- */

/**
 * Barber controller.
 *
 * Basit berber randevu sayfası ve AJAX endpoint'lerini yönetir.
 *
 * @package Controllers
 */
class Barber extends EA_Controller
{
    /**
     * Barber constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->load->model('providers_model');
        $this->load->model('customers_model');
        $this->load->model('appointments_model');
    }

    /**
     * Basit berber randevu sayfasını render et.
     */
    public function index(): void
    {
        if (!is_app_installed()) {
            redirect('installation');
            return;
        }

        $provider_id = (int) ($this->input->get('provider') ?: 0);

        // URL'den provider belirtilmişse onu kullan, yoksa ilk aktif berberi al.
        if ($provider_id) {
            $provider = $this->providers_model->find($provider_id);
        } else {
            $providers = $this->providers_model->get_available_providers();
            $provider = !empty($providers) ? $providers[0] : null;
        }

        if (!$provider) {
            show_error('Henüz aktif bir berber tanımlanmamış. Lütfen önce yönetim panelinden berber ekleyin.');
            return;
        }

        // Berberin sunduğu hizmetlerin listesi.
        $service_ids = !empty($provider['services']) ? $provider['services'] : [];

        if (empty($service_ids)) {
            show_error('Bu berbere ait aktif bir hizmet bulunamadı. Lütfen yönetim panelinden hizmet ekleyin.');
            return;
        }

        $services = $this->db
            ->where_in('id', $service_ids)
            ->where('is_private', 0)
            ->order_by('name ASC')
            ->get('ea_services')
            ->result_array();

        if (empty($services)) {
            show_error('Bu berbere ait aktif bir hizmet bulunamadı. Lütfen yönetim panelinden hizmet ekleyin.');
            return;
        }

        $today = date('Y-m-d');

        html_vars([
            'page_title' => setting('company_name') . ' — Randevu Al',
        ]);

        $this->load->view('barber/simple_booking', [
            'provider'     => $provider,
            'services'     => $services,
            'today'        => $today,
            'company_name' => setting('company_name'),
        ]);
    }

    /**
     * AJAX: Belirli bir tarih için müsait saatleri döndür.
     *
     * POST parametreleri: date, provider_id, service_id
     */
    public function get_available_hours(): void
    {
        try {
            $date        = $this->input->post('date');
            $provider_id = (int) $this->input->post('provider_id');
            $service_id  = (int) $this->input->post('service_id');

            if (!$date || !$provider_id || !$service_id) {
                json_response(['error' => 'Eksik parametreler: date, provider_id ve service_id zorunludur.']);
                return;
            }

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                json_response(['error' => 'Geçersiz tarih formatı. YYYY-MM-DD bekleniyor.']);
                return;
            }

            $service = $this->db->get_where('ea_services', ['id' => $service_id])->row_array();

            if (!$service) {
                json_response(['error' => 'Hizmet bulunamadı.']);
                return;
            }

            $duration = (int) $service['duration'];

            $available_hours = $this->_get_available_hours($date, $provider_id, $duration);
            $occupancy_rates = $this->_get_occupancy_rates($date, $provider_id, $duration);

            json_response([
                'available_hours' => $available_hours,
                'occupancy_rates' => $occupancy_rates,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Barber::get_available_hours — ' . $e->getMessage());
            json_response(['error' => 'Müsait saatler alınırken bir hata oluştu.']);
        }
    }

    /**
     * AJAX: Randevu kaydet.
     *
     * POST parametreleri: date, time, customer_name, customer_phone, provider_id, service_id
     */
    public function book_appointment(): void
    {
        try {
            $date          = trim((string) $this->input->post('date'));
            $time          = trim((string) $this->input->post('time'));
            $customer_name = trim((string) $this->input->post('customer_name'));
            $customer_phone = trim((string) $this->input->post('customer_phone'));
            $provider_id   = (int) $this->input->post('provider_id');
            $service_id    = (int) $this->input->post('service_id');

            // --- Validasyon ---

            if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                json_response(['success' => false, 'message' => 'Geçersiz tarih formatı.']);
                return;
            }

            if (!$time || !preg_match('/^\d{2}:\d{2}$/', $time)) {
                json_response(['success' => false, 'message' => 'Geçersiz saat formatı.']);
                return;
            }

            if (strtotime($date) < strtotime(date('Y-m-d'))) {
                json_response(['success' => false, 'message' => 'Geçmiş tarihler için randevu alınamaz.']);
                return;
            }

            if (strlen($customer_name) < 2 || strlen($customer_name) > 100) {
                json_response(['success' => false, 'message' => 'İsim 2-100 karakter arasında olmalıdır.']);
                return;
            }

            if (!preg_match('/^[\d\s\+\-\(\)]{7,20}$/', $customer_phone)) {
                json_response(['success' => false, 'message' => 'Geçersiz telefon numarası.']);
                return;
            }

            if (!$provider_id || !$service_id) {
                json_response(['success' => false, 'message' => 'Berber veya hizmet seçilmedi.']);
                return;
            }

            // --- Berber ve hizmet kontrolü ---

            $provider = $this->providers_model->find($provider_id);
            if (!$provider) {
                json_response(['success' => false, 'message' => 'Seçilen berber bulunamadı.']);
                return;
            }

            $service = $this->db->get_where('ea_services', ['id' => $service_id])->row_array();
            if (!$service) {
                json_response(['success' => false, 'message' => 'Seçilen hizmet bulunamadı.']);
                return;
            }

            // --- Çakışma kontrolü ---

            $start_datetime = $date . ' ' . $time . ':00';
            $end_datetime   = date('Y-m-d H:i:s', strtotime($start_datetime . ' +' . (int) $service['duration'] . ' minutes'));

            $conflict_count = $this->db
                ->where('id_users_provider', $provider_id)
                ->where('is_unavailability', 0)
                ->where('start_datetime <', $end_datetime)
                ->where('end_datetime >', $start_datetime)
                ->count_all_results('ea_appointments');

            if ($conflict_count > 0) {
                json_response(['success' => false, 'message' => 'Seçilen saat dolu. Lütfen başka bir saat seçin.']);
                return;
            }

            // --- Müşteri kaydet veya bul ---

            $name_parts = explode(' ', $customer_name, 2);
            $first_name = $name_parts[0];
            $last_name  = $name_parts[1] ?? '-';

            // Telefon numarasına göre mevcut müşteriyi ara.
            $existing = $this->db
                ->where('phone_number', $customer_phone)
                ->get('ea_users')
                ->row_array();

            if ($existing) {
                $customer_id = (int) $existing['id'];
            } else {
                // Müşteri rolü ID'sini al.
                $customer_role = $this->db
                    ->get_where('ea_roles', ['slug' => DB_SLUG_CUSTOMER])
                    ->row_array();

                if (empty($customer_role)) {
                    json_response(['success' => false, 'message' => 'Sistem hatası: Müşteri rolü bulunamadı.']);
                    return;
                }

                $this->db->insert('ea_users', [
                    'first_name'   => $first_name,
                    'last_name'    => $last_name,
                    'phone_number' => $customer_phone,
                    'email'        => null,
                    'id_roles'     => (int) $customer_role['id'],
                    'create_datetime' => date('Y-m-d H:i:s'),
                    'update_datetime' => date('Y-m-d H:i:s'),
                ]);

                $customer_id = (int) $this->db->insert_id();

                if (!$customer_id) {
                    json_response(['success' => false, 'message' => 'Müşteri kaydedilemedi.']);
                    return;
                }
            }

            // --- Randevu kaydet ---

            $appointment = [
                'start_datetime'    => $start_datetime,
                'end_datetime'      => $end_datetime,
                'notes'             => '',
                'is_unavailability' => 0,
                'id_users_customer' => $customer_id,
                'id_users_provider' => $provider_id,
                'id_services'       => $service_id,
                'color'             => $service['color'] ?? null,
            ];

            $appointment_id = $this->appointments_model->save($appointment);

            json_response([
                'success'        => true,
                'appointment_id' => $appointment_id,
                'message'        => 'Randevunuz başarıyla kaydedildi!',
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Barber::book_appointment — ' . $e->getMessage());
            json_response(['success' => false, 'message' => 'Bir sistem hatası oluştu. Lütfen daha sonra tekrar deneyin.']);
        }
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Verilen tarih ve berber için müsait saat dilimlerini döndür.
     *
     * @param string $date        YYYY-MM-DD
     * @param int    $provider_id
     * @param int    $duration    Dakika cinsinden hizmet süresi
     *
     * @return string[]  ['09:00', '10:00', ...]
     */
    private function _get_available_hours(string $date, int $provider_id, int $duration): array
    {
        $available = [];

        for ($hour = 9; $hour < 18; $hour++) {
            $time_slot      = sprintf('%02d:00', $hour);
            $start_datetime = $date . ' ' . $time_slot . ':00';
            $end_datetime   = date('Y-m-d H:i:s', strtotime($start_datetime . " +{$duration} minutes"));

            $conflicts = $this->db
                ->where('id_users_provider', $provider_id)
                ->where('is_unavailability', 0)
                ->where('start_datetime <', $end_datetime)
                ->where('end_datetime >', $start_datetime)
                ->count_all_results('ea_appointments');

            if ($conflicts === 0) {
                $available[] = $time_slot;
            }
        }

        return $available;
    }

    /**
     * Verilen tarih ve berber için saatlik doluluk oranlarını döndür.
     *
     * @param string $date        YYYY-MM-DD
     * @param int    $provider_id
     * @param int    $duration    Dakika cinsinden hizmet süresi
     *
     * @return array<string, int>  ['09:00' => 0, '10:00' => 100, ...]
     */
    private function _get_occupancy_rates(string $date, int $provider_id, int $duration): array
    {
        $occupancy = [];

        for ($hour = 9; $hour < 18; $hour++) {
            $time_slot      = sprintf('%02d:00', $hour);
            $start_datetime = $date . ' ' . $time_slot . ':00';
            $end_datetime   = date('Y-m-d H:i:s', strtotime($start_datetime . " +{$duration} minutes"));

            $count = $this->db
                ->where('id_users_provider', $provider_id)
                ->where('is_unavailability', 0)
                ->where('start_datetime <', $end_datetime)
                ->where('end_datetime >', $start_datetime)
                ->count_all_results('ea_appointments');

            $occupancy[$time_slot] = $count > 0 ? 100 : 0;
        }

        return $occupancy;
    }
}
