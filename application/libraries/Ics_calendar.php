<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Basit ICS Calendar sınıfı - Berber sistemi için minimal implementasyon
 */
class Ics_calendar
{
    public function __construct()
    {
        // Basit constructor
    }
    
    /**
     * Basit calendar metodu - şimdilik boş
     */
    public function get_calendar($appointments = [])
    {
        return '';
    }
    
    /**
     * Export metodu - şimdilik boş
     */
    public function export($appointments = [])
    {
        return '';
    }
}