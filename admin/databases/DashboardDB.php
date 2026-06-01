<?php
// =============================================================
// admin/databases/DashboardDB.php
// Dashboard-specific database queries with optimizations
// =============================================================

class DashboardDB {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Get all dashboard metrics for today
     * Uses cached metrics table for fast retrieval
     */
    public function getDashboardMetrics() {
        $today = date('Y-m-d');
        
        // Try to get cached metrics
        $stmt = $this->pdo->prepare("
            SELECT * FROM dashboard_metrics 
            WHERE metric_date = ? 
            LIMIT 1
        ");
        $stmt->execute([$today]);
        $metrics = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($metrics) {
            return $metrics;
        }

        // If not cached, calculate and cache it
        return $this->calculateAndCacheMetrics();
    }

    /**
     * Calculate dashboard metrics and cache them
     */
    public function calculateAndCacheMetrics() {
        $today = date('Y-m-d');
        $year = (int)date('Y');
        $month = (int)date('m');

        // Total registrations
        $totalReg = $this->pdo->query("SELECT COUNT(*) FROM registrations")
            ->fetchColumn();

        // Unique customers
        $uniqueCust = $this->pdo->query("SELECT COUNT(DISTINCT email) FROM registrations WHERE email <> ''")
            ->fetchColumn();

        // Active packages
        $activePkg = $this->pdo->query("SELECT COUNT(*) FROM packages WHERE status = 'active'")
            ->fetchColumn();

        // Registrations by status
        $stmt = $this->pdo->prepare("SELECT status, COUNT(*) as count FROM registrations GROUP BY status");
        $stmt->execute();
        $statuses = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        // Revenue calculations
        $monthlyRevenue = $this->calculateMonthlyRevenue($year, $month);
        $ytdRevenue = $this->calculateYtdRevenue($year);
        $avgValue = $totalReg ? round($ytdRevenue / $totalReg, 2) : 0;

        // Repeat customers
        $repeatStmt = $this->pdo->query("
            SELECT COUNT(DISTINCT email) FROM registrations 
            WHERE email <> '' 
            GROUP BY email 
            HAVING COUNT(*) > 1
        ");
        $repeatCustomers = $repeatStmt->rowCount();

        // New customers this month
        $newStmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT email) FROM (
                SELECT email, MIN(created_at) as first FROM registrations 
                WHERE email <> '' 
                GROUP BY email 
                HAVING YEAR(first) = ? AND MONTH(first) = ?
            ) new_custs
        ");
        $newStmt->execute([$year, $month]);
        $newCustomers = $newStmt->fetchColumn();

        // Repeat booking rate
        $repeatRate = $totalReg ? round(($repeatCustomers / $uniqueCust) * 100, 2) : 0;

        // Refunds this month
        $refundStmt = $this->pdo->prepare("
            SELECT COUNT(*) as count, 
                   SUM(COALESCE(p.price, 0) * GREATEST(CAST(r.group_size AS UNSIGNED), 1)) as amount
            FROM registrations r
            LEFT JOIN packages p ON p.title = r.package_name
            WHERE YEAR(r.created_at) = ? AND MONTH(r.created_at) = ? 
            AND LOWER(r.status) = 'cancelled'
        ");
        $refundStmt->execute([$year, $month]);
        $refundData = $refundStmt->fetch(PDO::FETCH_ASSOC);

        // Insert/Update cache
        $insertStmt = $this->pdo->prepare("
            INSERT INTO dashboard_metrics 
            (metric_date, total_registrations, total_customers_unique, active_packages,
             pending_registrations, confirmed_registrations, completed_registrations,
             cancelled_registrations, monthly_revenue, ytd_revenue, avg_booking_value,
             repeat_customers, new_customers_month, repeat_booking_rate,
             refunds_count, refunds_amount, last_updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                total_registrations = VALUES(total_registrations),
                total_customers_unique = VALUES(total_customers_unique),
                active_packages = VALUES(active_packages),
                pending_registrations = VALUES(pending_registrations),
                confirmed_registrations = VALUES(confirmed_registrations),
                completed_registrations = VALUES(completed_registrations),
                cancelled_registrations = VALUES(cancelled_registrations),
                monthly_revenue = VALUES(monthly_revenue),
                ytd_revenue = VALUES(ytd_revenue),
                avg_booking_value = VALUES(avg_booking_value),
                repeat_customers = VALUES(repeat_customers),
                new_customers_month = VALUES(new_customers_month),
                repeat_booking_rate = VALUES(repeat_booking_rate),
                refunds_count = VALUES(refunds_count),
                refunds_amount = VALUES(refunds_amount),
                last_updated_at = NOW()
        ");

        $insertStmt->execute([
            $today,
            $totalReg,
            $uniqueCust,
            $activePkg,
            $statuses['pending'] ?? 0,
            $statuses['confirmed'] ?? 0,
            $statuses['completed'] ?? 0,
            $statuses['cancelled'] ?? 0,
            $monthlyRevenue,
            $ytdRevenue,
            $avgValue,
            $repeatCustomers,
            $newCustomers,
            $repeatRate,
            $refundData['count'] ?? 0,
            $refundData['amount'] ?? 0
        ]);

        return $this->getDashboardMetrics();
    }

    /**
     * Get top 6 packages by revenue
     */
    public function getTopPackages() {
        $stmt = $this->pdo->query("
            SELECT * FROM v_top_packages 
            LIMIT 6
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get recent registrations (last 5)
     */
    public function getRecentRegistrations($limit = 5) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM v_recent_registrations 
            LIMIT ?
        ");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get customer repeat analysis
     */
    public function getRepeatCustomerAnalysis() {
        $stmt = $this->pdo->query("
            SELECT * FROM v_customer_repeat_analysis 
            LIMIT 10
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get monthly revenue for current year
     */
    public function getMonthlyRevenueChart() {
        $year = (int)date('Y');
        $stmt = $this->pdo->prepare("
            SELECT MONTH(r.created_at) AS month,
                   SUM(COALESCE(p.price, 0) * GREATEST(CAST(r.group_size AS UNSIGNED), 1)) AS revenue
            FROM registrations r
            LEFT JOIN packages p ON p.title = r.package_name
            WHERE YEAR(r.created_at) = ?
            GROUP BY MONTH(r.created_at)
            ORDER BY MONTH(r.created_at)
        ");
        $stmt->execute([$year]);
        
        $monthlyData = array_fill(0, 12, 0.0);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $idx = max(0, min(11, (int)$row['month'] - 1));
            $monthlyData[$idx] = (float)$row['revenue'];
        }

        return $monthlyData;
    }

    /**
     * Get registration status distribution
     */
    public function getStatusDistribution() {
        $stmt = $this->pdo->query("
            SELECT status, COUNT(*) as count FROM registrations 
            GROUP BY status 
            ORDER BY count DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /**
     * Get VIP customers (repeat bookers)
     */
    public function getVIPCustomers($limit = 10) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM v_customer_repeat_analysis 
            WHERE booking_count > 1 
            ORDER BY lifetime_value DESC 
            LIMIT ?
        ");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Log dashboard access
     */
    public function logDashboardAccess($adminId, $section = null, $action = 'view') {
        $stmt = $this->pdo->prepare("
            INSERT INTO dashboard_logs (admin_id, action, section, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?)
        ");

        $ip = $this->getClientIP();
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

        $stmt->execute([
            $adminId,
            $action,
            $section,
            $ip,
            substr($userAgent, 0, 255)
        ]);
    }

    /**
     * Get client IP address
     */
    private function getClientIP() {
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            return $_SERVER['HTTP_CF_CONNECTING_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } else {
            return $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        }
    }

    /**
     * Calculate monthly revenue
     */
    private function calculateMonthlyRevenue($year, $month) {
        $stmt = $this->pdo->prepare("
            SELECT SUM(COALESCE(p.price, 0) * GREATEST(CAST(r.group_size AS UNSIGNED), 1))
            FROM registrations r
            LEFT JOIN packages p ON p.title = r.package_name
            WHERE YEAR(r.created_at) = ? AND MONTH(r.created_at) = ?
        ");
        $stmt->execute([$year, $month]);
        return (float)($stmt->fetchColumn() ?? 0);
    }

    /**
     * Calculate year-to-date revenue
     */
    private function calculateYtdRevenue($year) {
        $stmt = $this->pdo->prepare("
            SELECT SUM(COALESCE(p.price, 0) * GREATEST(CAST(r.group_size AS UNSIGNED), 1))
            FROM registrations r
            LEFT JOIN packages p ON p.title = r.package_name
            WHERE YEAR(r.created_at) = ?
        ");
        $stmt->execute([$year]);
        return (float)($stmt->fetchColumn() ?? 0);
    }

    /**
     * Get summary stats (cached version)
     */
    public function getSummaryStats() {
        $stmt = $this->pdo->query("SELECT * FROM v_dashboard_summary LIMIT 1");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: [
            'total_bookings' => 0,
            'total_unique_customers' => 0,
            'pending_count' => 0,
            'confirmed_count' => 0,
            'active_packages' => 0,
            'ytd_revenue' => 0,
            'monthly_revenue' => 0
        ];
    }

    /**
     * Invalidate dashboard cache
     */
    public function invalidateCache() {
        $stmt = $this->pdo->prepare("DELETE FROM dashboard_metrics WHERE metric_date = ?");
        $stmt->execute([date('Y-m-d')]);
    }

    /**
     * Get dashboard performance report
     */
    public function getPerformanceReport($year = null) {
        $year = $year ?? date('Y');

        $stmt = $this->pdo->prepare("
            SELECT 
                MONTH(r.created_at) as month,
                COUNT(*) as bookings,
                COUNT(DISTINCT r.email) as customers,
                SUM(COALESCE(p.price, 0) * GREATEST(CAST(r.group_size AS UNSIGNED), 1)) as revenue,
                AVG(COALESCE(p.price, 0) * GREATEST(CAST(r.group_size AS UNSIGNED), 1)) as avg_value
            FROM registrations r
            LEFT JOIN packages p ON p.title = r.package_name
            WHERE YEAR(r.created_at) = ?
            GROUP BY MONTH(r.created_at)
            ORDER BY MONTH(r.created_at)
        ");
        $stmt->execute([$year]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
