import { useState, useEffect } from 'react'
import { toast } from 'react-hot-toast'
import modulesService from '../../../services/modulesService'
import { motion } from 'framer-motion'
import { GlassCard } from '../../ui/GlassCard'
import Button from '../../ui/Button'
import Counter from '../../ui/Counter'
import Modal from '../../ui/Modal'
import { Input, Select } from '../../ui/Input'
import {
  Plus,
  GraduationCap,
  BookOpen,
  CheckCircle2,
  PlayCircle,
  Circle,
  Clock,
  Star,
  Users,
} from 'lucide-react'

const COURSES = [
  { id: 1, title: 'CRM Fundamentals', category: 'Onboarding', duration: '2h 30m', progress: 100, enrolled: 24, rating: 4.8 },
  { id: 2, title: 'Advanced Sales Techniques', category: 'Sales', duration: '4h 15m', progress: 65, enrolled: 18, rating: 4.6 },
  { id: 3, title: 'Data Privacy & GDPR', category: 'Compliance', duration: '1h 45m', progress: 0, enrolled: 31, rating: 4.2 },
  { id: 4, title: 'Leadership Essentials', category: 'Management', duration: '6h', progress: 30, enrolled: 9, rating: 4.9 },
  { id: 5, title: 'Customer Support Excellence', category: 'Support', duration: '3h', progress: 100, enrolled: 15, rating: 4.7 },
  { id: 6, title: 'Marketing Analytics', category: 'Marketing', duration: '5h', progress: 10, enrolled: 12, rating: 4.4 },
]

const CAT_COLOR = {
  Onboarding: 'text-indigo-400 bg-indigo-500/10 border-indigo-500/20',
  Sales: 'text-emerald-400 bg-emerald-500/10 border-emerald-500/20',
  Compliance: 'text-rose-400 bg-rose-500/10 border-rose-500/20',
  Management: 'text-violet-400 bg-violet-500/10 border-violet-500/20',
  Support: 'text-cyan-400 bg-cyan-500/10 border-cyan-500/20',
  Marketing: 'text-amber-400 bg-amber-500/10 border-amber-500/20',
}

const KPI_STYLE = {
  indigo: 'bg-indigo-500/10 border-indigo-500/20 text-indigo-400',
  emerald: 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400',
  amber: 'bg-amber-500/10 border-amber-500/20 text-amber-400',
  slate: 'bg-slate-500/10 border-slate-500/20 text-slate-400',
}

const EMPTY_FORM = { title: '', category: 'Onboarding', duration: '1h', rating: 5.0 }

export default function Training() {
  const [courses, setCourses] = useState([])
  const [cat, setCat] = useState('All')
  const [showModal, setShowModal] = useState(false)
  const [saving, setSaving] = useState(false)
  const [formData, setFormData] = useState(EMPTY_FORM)

  useEffect(() => { fetchCourses() }, [])

  const fetchCourses = async () => {
    try {
      const res = await modulesService.getCourses()
      const rows = res.data?.data ?? []
      setCourses(rows.map(c => ({
        id: c.id, title: c.title, category: c.category || 'Onboarding',
        duration: c.duration || '—', progress: Number(c.progress) || 0,
        enrolled: 0, rating: Number(c.rating) || 0,
      })))
    } catch (err) {
      if (err?.response?.status === 401) toast.error('Please sign in to view courses')
      else toast.error('Failed to load courses')
    }
  }

  const cats = ['All', ...new Set(courses.map(c => c.category))]
  const filtered = courses.filter(c => cat === 'All' || c.category === cat)
  const completed = courses.filter(c => c.progress === 100).length
  const inProgress = courses.filter(c => c.progress > 0 && c.progress < 100).length

  const handleAddCourse = async (e) => {
    e.preventDefault()
    if (!formData.title) {
      toast.error('Please enter a course title')
      return
    }
    setSaving(true)
    const t = toast.loading('Saving course to database...')
    try {
      await modulesService.createCourse({
        title: formData.title,
        category: formData.category,
        duration: formData.duration,
        rating: parseFloat(formData.rating) || 0,
        progress: 0,
      })
      toast.success('Course added and saved!', { id: t })
      setShowModal(false)
      setFormData(EMPTY_FORM)
      fetchCourses()
    } catch (err) {
      toast.error(err?.response?.status === 401 ? 'Not authorized — please sign in again' : (err?.response?.data?.message || 'Failed to save course'), { id: t })
    } finally { setSaving(false) }
  }

  return (
    <div className="space-y-10 pb-20">
      <div className="flex flex-col md:flex-row md:items-end justify-between gap-6">
        <div>
          <motion.div
            initial={{ opacity: 0, x: -20 }}
            animate={{ opacity: 1, x: 0 }}
            className="flex items-center gap-3 mb-2"
          >
            <div className="w-8 h-8 rounded-lg bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center">
              <GraduationCap size={18} className="text-indigo-400" />
            </div>
            <span className="text-[10px] font-bold text-indigo-400 uppercase tracking-[0.3em]">Learning & Development</span>
          </motion.div>
          <h1 className="text-5xl font-black text-white tracking-tightest">Training</h1>
          <p className="text-slate-500 text-sm mt-2 font-medium max-w-md">Courses, learning paths & certifications — keep the whole team leveling up.</p>
        </div>
        <div className="flex items-center gap-4">
          <Button variant="primary" size="md" icon={<Plus size={18} />} onClick={() => setShowModal(true)}>Add Course</Button>
        </div>
      </div>

      {/* KPIs */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        {[
          { label: 'Total Courses', value: courses.length, icon: BookOpen, color: 'indigo' },
          { label: 'Completed', value: completed, icon: CheckCircle2, color: 'emerald' },
          { label: 'In Progress', value: inProgress, icon: PlayCircle, color: 'amber' },
          { label: 'Not Started', value: courses.filter(c => c.progress === 0).length, icon: Circle, color: 'slate' },
        ].map((k, i) => (
          <GlassCard key={k.label} delay={i * 0.1}>
            <div className="flex items-center gap-4 mb-4">
              <div className={`p-2 rounded-lg border ${KPI_STYLE[k.color]}`}>
                <k.icon size={16} />
              </div>
              <p className="text-slate-500 text-[10px] font-bold uppercase tracking-widest">{k.label}</p>
            </div>
            <p className="text-3xl font-black text-white tracking-tighter">
              <Counter value={k.value} />
            </p>
          </GlassCard>
        ))}
      </div>

      {/* Overall progress */}
      <GlassCard>
        <div className="flex items-center justify-between mb-4">
          <p className="text-slate-500 text-[10px] font-bold uppercase tracking-widest">Your Progress</p>
          <p className="text-slate-400 text-xs font-bold">{completed}/{courses.length} courses complete</p>
        </div>
        <div className="h-3 bg-white/[0.05] rounded-full overflow-hidden">
          <motion.div
            initial={{ width: 0 }}
            animate={{ width: `${(completed / courses.length) * 100}%` }}
            transition={{ duration: 1, ease: [0.22, 1, 0.36, 1] }}
            className="h-full bg-gradient-to-r from-indigo-500 to-cyan-400 rounded-full shadow-[0_0_15px_rgba(99,102,241,0.4)]"
          />
        </div>
        <p className="text-slate-500 text-[10px] font-bold uppercase tracking-widest mt-3">{Math.round((completed / courses.length) * 100)}% overall completion</p>
      </GlassCard>

      <div className="space-y-6">
        {/* Category filter */}
        <div className="flex gap-2 p-1 bg-white/[0.03] border border-white/[0.05] rounded-xl overflow-x-auto scrollbar-hide w-fit max-w-full">
          {cats.map(c => (
            <button
              key={c}
              onClick={() => setCat(c)}
              className={`px-4 py-2 rounded-lg text-[10px] font-bold uppercase tracking-widest transition-all whitespace-nowrap
                ${cat === c ? 'bg-indigo-500 text-white shadow-lg' : 'text-slate-500 hover:text-white hover:bg-white/[0.05]'}`}
            >
              {c}
            </button>
          ))}
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
          {filtered.map((course, i) => (
            <GlassCard key={course.id} delay={i * 0.05} className="cursor-pointer">
              <div className="flex items-start justify-between mb-4">
                <span className={`text-[10px] px-2 py-0.5 rounded-lg font-black uppercase tracking-widest border ${CAT_COLOR[course.category] || KPI_STYLE.slate}`}>
                  {course.category}
                </span>
                <span className="text-slate-500 text-[10px] font-bold uppercase tracking-widest inline-flex items-center gap-1">
                  <Clock size={10} /> {course.duration}
                </span>
              </div>
              <h3 className="text-white font-bold text-base tracking-tight mb-5">{course.title}</h3>

              <div className="mb-4">
                <div className="flex justify-between mb-2">
                  <span className="text-slate-500 text-[10px] font-bold uppercase tracking-widest">Progress</span>
                  <span className={`text-xs font-black ${course.progress === 100 ? 'text-emerald-400' : 'text-white'}`}>{course.progress}%</span>
                </div>
                <div className="h-1.5 bg-white/[0.05] rounded-full overflow-hidden">
                  <div
                    className={`h-full rounded-full transition-all
                      ${course.progress === 100 ? 'bg-emerald-500 shadow-[0_0_10px_rgba(16,185,129,0.4)]' : 'bg-gradient-to-r from-indigo-500 to-cyan-400'}`}
                    style={{ width: `${course.progress}%` }}
                  />
                </div>
              </div>

              <div className="flex items-center justify-between">
                <div className="flex items-center gap-1.5 text-xs">
                  <Star size={12} className="text-amber-400 fill-amber-400" />
                  <span className="text-amber-400 font-bold">{course.rating}</span>
                  <span className="text-slate-500 font-medium inline-flex items-center gap-1 ml-1">
                    <Users size={10} /> {course.enrolled} enrolled
                  </span>
                </div>
                <Button
                  variant={course.progress > 0 && course.progress < 100 ? 'primary' : 'secondary'}
                  size="sm"
                >
                  {course.progress === 100 ? 'Done' : course.progress > 0 ? 'Continue' : 'Start'}
                </Button>
              </div>
            </GlassCard>
          ))}
        </div>
      </div>

      {/* Add Course Modal */}
      <Modal
        open={showModal}
        onClose={() => setShowModal(false)}
        title="Add New Training Course"
        footer={
          <>
            <Button variant="secondary" onClick={() => setShowModal(false)}>Cancel</Button>
            <Button variant="primary" onClick={handleAddCourse}>Add Course</Button>
          </>
        }
      >
        <form onSubmit={handleAddCourse} className="space-y-6">
          <Input
            label="Course Title"
            value={formData.title}
            onChange={e => setFormData({ ...formData, title: e.target.value })}
            placeholder="e.g. Advanced React Patterns"
          />
          <div className="grid grid-cols-2 gap-4">
            <Select
              label="Category"
              value={formData.category}
              onChange={e => setFormData({ ...formData, category: e.target.value })}
            >
              {Object.keys(CAT_COLOR).map(c => <option key={c} value={c}>{c}</option>)}
            </Select>
            <Input
              label="Duration"
              value={formData.duration}
              onChange={e => setFormData({ ...formData, duration: e.target.value })}
              placeholder="e.g. 2h 30m"
            />
          </div>
          <Input
            label="Rating (0-5)"
            type="number"
            step="0.1"
            value={formData.rating}
            onChange={e => setFormData({ ...formData, rating: e.target.value })}
            placeholder="5.0"
          />
        </form>
      </Modal>
    </div>
  )
}
