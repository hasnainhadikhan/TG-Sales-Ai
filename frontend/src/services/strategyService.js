import api from './api';

const strategyService = {
  // ── Goals ──
  getGoals:    () => api.get('/strategy/goals'),
  createGoal:  (data) => api.post('/strategy/goals', data),
  updateGoal:  (id, data) => api.put(`/strategy/goals/${id}`, data),
  deleteGoal:  (id) => api.delete(`/strategy/goals/${id}`),

  // ── Module items (Vision / Values / Objectives / OKRs / KPIs / SOPs) ──
  getItems:    (module) => api.get('/strategy/items', { params: module ? { module } : {} }),
  createItem:  (data) => api.post('/strategy/items', data),
  updateItem:  (id, data) => api.put(`/strategy/items/${id}`, data),
  deleteItem:  (id) => api.delete(`/strategy/items/${id}`),
};

export default strategyService;
