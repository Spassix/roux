-- ============================================
-- 🔄 FONCTION SQL POUR RÉINITIALISER LA ROUE
-- ============================================
-- Cette fonction permet de réinitialiser complètement la roue de la chance
-- en supprimant tous les codes, utilisations et enregistrements quotidiens

CREATE OR REPLACE FUNCTION reset_wheel_of_fortune()
RETURNS json AS $$
DECLARE
    deleted_codes INTEGER;
    deleted_usage INTEGER;
    deleted_daily INTEGER;
BEGIN
    -- Supprimer les utilisations de codes de la roue dans coupon_usage
    DELETE FROM coupon_usage 
    WHERE coupon_code LIKE 'WHEEL-%';
    GET DIAGNOSTICS deleted_usage = ROW_COUNT;
    
    -- Supprimer tous les codes de la roue
    DELETE FROM wheel_codes;
    GET DIAGNOSTICS deleted_codes = ROW_COUNT;
    
    -- Supprimer toutes les utilisations quotidiennes
    DELETE FROM wheel_daily_usage;
    GET DIAGNOSTICS deleted_daily = ROW_COUNT;
    
    -- Retourner un résumé
    RETURN json_build_object(
        'success', true,
        'deleted_codes', deleted_codes,
        'deleted_usage', deleted_usage,
        'deleted_daily', deleted_daily,
        'message', 'Roue de la chance réinitialisée avec succès'
    );
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

-- Donner les permissions nécessaires
GRANT EXECUTE ON FUNCTION reset_wheel_of_fortune() TO service_role;


