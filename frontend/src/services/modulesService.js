import api from './api';

const modulesService = {
  // Marketing
  getCampaigns:   () => api.get('/marketing/campaigns'),
  createCampaign: (data) => api.post('/marketing/campaigns', data),

  // After Sales
  getCustomers:   () => api.get('/aftersales/customers'),
  createCustomer: (data) => api.post('/aftersales/customers', data),

  // Support
  getTickets:   () => api.get('/support/tickets'),
  createTicket: (data) => api.post('/support/tickets', data),

  // Operations (Inventory)
  getInventory:   () => api.get('/operations/inventory'),
  createInventory: (data) => api.post('/operations/inventory', data),

  // Documents
  getDocuments:   () => api.get('/documents'),
  createDocument: (data) => api.post('/documents', data),

  // Meetings
  getMeetings:   () => api.get('/meetings'),
  createMeeting: (data) => api.post('/meetings', data),

  // Training (Courses)
  getCourses:   () => api.get('/training/courses'),
  createCourse: (data) => api.post('/training/courses', data),
};

export default modulesService;
