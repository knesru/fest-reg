-- Состояние автомобиля: сохранённый / восстановленный (Спутник 2026)
ALTER TABLE `auto`
  ADD COLUMN `condition_auto` ENUM('PRESERVED','RESTORED') NULL DEFAULT NULL
  AFTER `name_model_auto`;
