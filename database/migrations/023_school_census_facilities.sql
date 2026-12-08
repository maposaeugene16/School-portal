USE mavambo_school;

CREATE TABLE IF NOT EXISTS school_census_facility_responses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  census_return_id BIGINT UNSIGNED NOT NULL,
  indicator_code VARCHAR(50) NOT NULL,
  response_value VARCHAR(160) NULL,
  numeric_value INT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_census_facility_indicator (census_return_id,indicator_code),
  CONSTRAINT fk_census_facility_return FOREIGN KEY (census_return_id) REFERENCES school_census_returns(id) ON DELETE CASCADE,
  CONSTRAINT fk_census_facility_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
