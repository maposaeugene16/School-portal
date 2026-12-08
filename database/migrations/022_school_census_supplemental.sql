USE mavambo_school;

CREATE TABLE IF NOT EXISTS school_census_returns (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  census_year SMALLINT UNSIGNED NOT NULL,
  census_date DATE NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_school_census_year (census_year),
  CONSTRAINT fk_census_return_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_census_return_updater FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS school_census_supplemental_counts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  census_return_id BIGINT UNSIGNED NOT NULL,
  metric_domain ENUM('OVC/BEAM learners','Functional difficulties','Teacher qualification and training','Non-formal education','National examination outcomes') NOT NULL,
  category VARCHAR(120) NOT NULL,
  sex ENUM('F','M','All') NOT NULL DEFAULT 'All',
  form_level TINYINT UNSIGNED NOT NULL DEFAULT 0,
  metric_count INT UNSIGNED NOT NULL,
  entered_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_census_supplemental (census_return_id,metric_domain,category,sex,form_level),
  INDEX idx_census_supplemental_domain (census_return_id,metric_domain,form_level),
  CONSTRAINT fk_census_supplemental_return FOREIGN KEY (census_return_id) REFERENCES school_census_returns(id) ON DELETE CASCADE,
  CONSTRAINT fk_census_supplemental_user FOREIGN KEY (entered_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
