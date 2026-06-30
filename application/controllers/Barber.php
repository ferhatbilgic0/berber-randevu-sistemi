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
    // Gün adları → working_plan anahtarları
    private array $day_map = [
        0 => 'sunday',
        1 => 'monday',
        2 => 'tuesday',
        3 => 'wednesday',
        4 => 'thursday',
        5 => 'friday',
        6 => 'saturday',
    ];

    /**
     * Barber constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->load->model('providers_model');
        $this->load->model('customers_model');
        $this->load->model('appointments_model');
        $this->load->model('salons_model');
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

        $back_url   = site_url();
        $back_label = '← Salon listesine dön';

        if (!empty($provider['id_salon'])) {
            $salon = $this->salons_model->find((int) $provider['id_salon']);

            if ($salon) {
                $back_url   = site_url('salon/' . $salon['slug']);
                $back_label = '← ' . $salon['name'] . ' salonuna dön';
            }
        }

        html_vars([
            'page_title' => setting('company_name') . ' — Randevu Al',
        ]);

        $this->load->view('barber/simple_booking', [
            'provider'     => $provider,
            'services'     => $services,
            'today'        => $today,
            'company_name' => setting('company_name'),
            'back_url'     => $back_url,
            'back_label'   => $back_label,
        ]);
    }

    /**
     * AJAX: Belirli bir tarih için müsait saatleri döndür.
     */
    public function get_available_hours(): void
    {
        try {
            $date        = $this->input->post('date');
            $provider_id = (int) $this->input->post('provider_id');
            $service_id  = (int) $this->input->post('service_id');

            if (!$date || !$provider_id || !$service_id) {
                json_response(['error' => 'Eksik parametreler.']);
                return;
            }

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                json_response(['error' => 'Geçersiz tarih formatı.']);
                return;
            }

            $service = $this->db->get_where('ea_services', ['id' => $service_id])->row_array();

            if (!$service) {
                json_response(['error' => 'Hizmet bulunamadı.']);
                return;
            }

            $duration = (int) $service['duration'];

            // Berberin çalışma planını al
            $working_plan = $this->_get_working_plan($provider_id, $date);

            if ($working_plan === null) {
                // Bu gün çalışmıyor
                json_response([
                    'available_hours' => [],
                    'occupancy_rates' => [],
                    'closed'          => true,
                    'message'         => 'Berber bu gün çalışmıyor.',
                ]);
                return;
            }

            $available_hours = $this->_get_available_hours($date, $provider_id, $duration, $working_plan);
            $occupancy_rates = $this->_get_occupancy_rates($date, $provider_id, $duration, $working_plan);

            json_response([
                'available_hours' => $available_hours,
                'occupancy_rates' => $occupancy_rates,
                'work_start'      => $working_plan['start'],
                'work_end'        => $working_plan['end'],
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Barber::get_available_hours — ' . $e->getMessage());
            json_response(['error' => 'Müsait saatler alınırken bir hata oluştu.']);
        }
    }

    /**
     * AJAX: Randevu kaydet.
     */
    public function book_appointment(): void
    {
        try {
            $date           = trim((string) $this->input->post('date'));
            $time           = trim((string) $this->input->post('time'));
            $customer_name  = trim((string) $this->input->post('customer_name'));
            $customer_phone = trim((string) $this->input->post('customer_phone'));
            $provider_id    = (int) $this->input->post('provider_id');
            $service_id     = (int) $this->input->post('service_id');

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

            $normalized_phone = normalize_phone($customer_phone);

            if (strlen($normalized_phone) !== 10) {
                json_response(['success' => false, 'message' => 'Geçersiz telefon numarası.']);
                return;
            }

            $stored_phone = format_phone_tr($normalized_phone);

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

            // --- Çalışma günü kontrolü ---

            $working_plan = $this->_get_working_plan($provider_id, $date);
            if ($working_plan === null) {
                json_response(['success' => false, 'message' => 'Berber bu gün çalışmıyor.']);
                return;
            }

            // --- Transaction: çakışma kontrolü + müşteri + randevu atomik ---

            $start_datetime = $date . ' ' . $time . ':00';
            $end_datetime   = date('Y-m-d H:i:s', strtotime($start_datetime . ' +' . (int) $service['duration'] . ' minutes'));

            $name_parts = explode(' ', $customer_name, 2);
            $first_name = $name_parts[0];
            $last_name  = $name_parts[1] ?? '-';

            $this->db->trans_begin();

            $lock = $this->db->query(
                'SELECT id FROM ea_users WHERE id = ? FOR UPDATE',
                [$provider_id]
            )->row_array();

            if (!$lock) {
                $this->db->trans_rollback();
                json_response(['success' => false, 'message' => 'Seçilen berber bulunamadı.']);
                return;
            }

            $conflict_count = $this->db
                ->where('id_users_provider', $provider_id)
                ->where('is_unavailability', 0)
                ->where('start_datetime <', $end_datetime)
                ->where('end_datetime >', $start_datetime)
                ->count_all_results('ea_appointments');

            if ($conflict_count > 0) {
                $this->db->trans_rollback();
                json_response(['success' => false, 'message' => 'Seçilen saat dolu. Lütfen başka bir saat seçin.']);
                return;
            }

            $existing = $this->_find_customer_by_phone($normalized_phone);

            if ($existing) {
                $customer_id = (int) $existing['id'];

                $this->db->update('ea_users', [
                    'first_name'      => $first_name,
                    'last_name'       => $last_name,
                    'phone_number'    => $stored_phone,
                    'update_datetime' => date('Y-m-d H:i:s'),
                ], ['id' => $customer_id]);
            } else {
                $customer_role = $this->db
                    ->get_where('ea_roles', ['slug' => DB_SLUG_CUSTOMER])
                    ->row_array();

                if (empty($customer_role)) {
                    $this->db->trans_rollback();
                    json_response(['success' => false, 'message' => 'Sistem hatası: Müşteri rolü bulunamadı.']);
                    return;
                }

                $this->db->insert('ea_users', [
                    'first_name'      => $first_name,
                    'last_name'       => $last_name,
                    'phone_number'    => $stored_phone,
                    'email'           => null,
                    'id_roles'        => (int) $customer_role['id'],
                    'create_datetime' => date('Y-m-d H:i:s'),
                    'update_datetime' => date('Y-m-d H:i:s'),
                ]);

                $customer_id = (int) $this->db->insert_id();

                if (!$customer_id) {
                    $this->db->trans_rollback();
                    json_response(['success' => false, 'message' => 'Müşteri kaydedilemedi.']);
                    return;
                }
            }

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

            if ($this->db->trans_status() === false) {
                $this->db->trans_rollback();
                json_response(['success' => false, 'message' => 'Randevu kaydedilemedi. Lütfen tekrar deneyin.']);
                return;
            }

            $this->db->trans_commit();

            // Onay için randevu detaylarını döndür
            json_response([
                'success'        => true,
                'appointment_id' => $appointment_id,
                'message'        => 'Randevunuz başarıyla alındı!',
                'details'        => [
                    'date'     => date('d.m.Y', strtotime($date)),
                    'time'     => $time,
                    'service'  => $service['name'],
                    'provider' => $provider['first_name'] . ' ' . $provider['last_name'],
                    'duration' => $service['duration'],
                ],
            ]);
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            log_message('error', 'Barber::book_appointment — ' . $e->getMessage());
            json_response(['success' => false, 'message' => 'Bir sistem hatası oluştu. Lütfen daha sonra tekrar deneyin.']);
        }
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Normalize edilmiş telefon ile müşteri kaydı bul.
     */
    private function _find_customer_by_phone(string $normalized_phone): ?array
    {
        $role = $this->db->get_where('ea_roles', ['slug' => DB_SLUG_CUSTOMER])->row_array();

        if (empty($role)) {
            return null;
        }

        $customers = $this->db
            ->select('id, first_name, last_name, phone_number')
            ->where('id_roles', (int) $role['id'])
            ->where('phone_number IS NOT NULL', null, false)
            ->where('phone_number !=', '')
            ->get('ea_users')
            ->result_array();

        foreach ($customers as $customer) {
            if (normalize_phone($customer['phone_number']) === $normalized_phone) {
                return $customer;
            }
        }

        return null;
    }

    /**
     * Berberin belirli bir gün için çalışma planını döndür.
     * Çalışmıyorsa null döner.
     *
     * @return array|null ['start' => '09:00', 'end' => '18:00', 'breaks' => [...]]
     */
    private function _get_working_plan(int $provider_id, string $date): ?array
    {
        $settings = $this->db
            ->get_where('ea_user_settings', ['id_users' => $provider_id])
            ->row_array();

        if (empty($settings['working_plan'])) {
            // Ayar yoksa varsayılan 09:00-18:00
            return ['start' => '09:00', 'end' => '18:00', 'breaks' => []];
        }

        $plan = json_decode($settings['working_plan'], true);

        if (!is_array($plan)) {
            return ['start' => '09:00', 'end' => '18:00', 'breaks' => []];
        }

        $day_of_week = (int) date('w', strtotime($date));
        $day_name    = $this->day_map[$day_of_week];

        $day_plan = $plan[$day_name] ?? null;

        // null veya boş ise o gün kapalı
        if (empty($day_plan) || empty($day_plan['start']) || empty($day_plan['end'])) {
            return null;
        }

        return $day_plan;
    }

    /**
     * Verilen tarih ve berber için müsait saat dilimlerini döndür.
     */
    private function _get_available_hours(string $date, int $provider_id, int $duration, array $working_plan): array
    {
        $available  = [];
        $work_start = strtotime($date . ' ' . $working_plan['start']);
        $work_end   = strtotime($date . ' ' . $working_plan['end']);
        $breaks     = $working_plan['breaks'] ?? [];

        $current = $work_start;

        while ($current + ($duration * 60) <= $work_end) {
            $time_slot      = date('H:i', $current);
            $start_datetime = $date . ' ' . $time_slot . ':00';
            $end_datetime   = date('Y-m-d H:i:s', $current + ($duration * 60));

            // Mola kontrolü
            $in_break = false;
            foreach ($breaks as $break) {
                $break_start = strtotime($date . ' ' . $break['start']);
                $break_end   = strtotime($date . ' ' . $break['end']);
                if ($current < $break_end && ($current + $duration * 60) > $break_start) {
                    $in_break = true;
                    break;
                }
            }

            if (!$in_break) {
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

            $current += $duration * 60; // Hizmet süresi kadar ilerle
        }

        return $available;
    }

    /**
     * Verilen tarih ve berber için saatlik doluluk oranlarını döndür.
     */
    private function _get_occupancy_rates(string $date, int $provider_id, int $duration, array $working_plan): array
    {
        $occupancy  = [];
        $work_start = strtotime($date . ' ' . $working_plan['start']);
        $work_end   = strtotime($date . ' ' . $working_plan['end']);

        $current = $work_start;

        while ($current + ($duration * 60) <= $work_end) {
            $time_slot      = date('H:i', $current);
            $start_datetime = $date . ' ' . $time_slot . ':00';
            $end_datetime   = date('Y-m-d H:i:s', $current + ($duration * 60));

            $count = $this->db
                ->where('id_users_provider', $provider_id)
                ->where('is_unavailability', 0)
                ->where('start_datetime <', $end_datetime)
                ->where('end_datetime >', $start_datetime)
                ->count_all_results('ea_appointments');

            $occupancy[$time_slot] = $count > 0 ? 100 : 0;

            $current += $duration * 60; // Hizmet süresi kadar ilerle
        }

        return $occupancy;
    }
}
