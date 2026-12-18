SELECT
	sm_log_type,
	sm_log_message,
	sm_log_other,
	array_agg(sm_log_trace) AS trace,
	COUNT(*) AS counter
FROM public.sm_logs_generated_year_2026
WHERE sm_log_type IN ('Error', 'Exception (General)', 'Exception (Middleware)', 'Exception (Resourse Not Found)')
	AND sm_log_inserted_timestamp::date = CURRENT_DATE
GROUP BY sm_log_type, sm_log_message, sm_log_other;

/*
DELETE FROM public.sm_logs_generated_year_2026
WHERE sm_log_other ILIKE 'Error: stream_socket_client(): Unable to connect to %';
*/
